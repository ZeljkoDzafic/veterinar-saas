<?php

namespace Tests\Feature\Inventory;

use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Inventory\InvoiceMedicationService;
use App\Models\InventoryBatch;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\User;
use App\Services\InventoryService;
use App\Support\Tenancy\TenantContext;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

class InvoiceMedicationTest extends TestCase
{
    use PortFixtures;

    private Organization $org;

    private InventoryItem $item;

    private Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::forceCreate(['first_name' => 'T', 'last_name' => 'A', 'email' => 'inv@example.test', 'password' => bcrypt('x'), 'status' => 'active']));
        $this->org = $this->makeOrg('Zalihe');
        app(TenantContext::class)->setTenant($this->org);
        $owner = $this->makeOwner($this->org, 'f@example.test', 'Fakt');
        $animal = $this->makeAnimal($this->org, $owner, 'Reks');
        $this->item = InventoryItem::forceCreate(['organization_id' => $this->org->id, 'code' => 'M1', 'name' => 'Amoksicilin', 'type' => 'medication', 'default_unit' => 'pcs', 'sale_price' => 10, 'vat_rate' => 17, 'is_active' => true]);
        app(InventoryService::class)->receiveStock((string) $this->org->id, (string) $this->item->id, 10, 'B1', null, 4.0);
        $this->invoice = Invoice::forceCreate(['organization_id' => $this->org->id, 'owner_id' => $owner->id, 'animal_id' => $animal->id, 'invoice_number' => 'INV-1', 'issue_date' => now()->toDateString(), 'due_date' => now()->addWeek()->toDateString(), 'line_items' => [], 'status' => 'draft']);
    }

    #[Test]
    public function addingALineDispensesStockAndMovesTheTotalsByExactlyThatLine(): void
    {
        $line = app(InvoiceMedicationService::class)->addLine($this->invoice, $this->item, 3);

        $inv = $this->invoice->refresh();
        $this->assertSame('30.00', (string) $inv->subtotal);
        $this->assertSame('5.10', (string) $inv->vat_amount);
        $this->assertSame('35.10', (string) $inv->total);
        $this->assertSame(7.0, (float) InventoryBatch::first()->quantity_remaining);
        $this->assertSame($inv->id, (int) InventoryMovement::where('type', 'dispense')->value('related_invoice_id'));
        $this->assertSame($line['id'], $inv->line_items[0]['id']);
    }

    #[Test]
    public function removingTheLineReturnsTheStockAndTheTotals(): void
    {
        $svc = app(InvoiceMedicationService::class);
        $line = $svc->addLine($this->invoice, $this->item, 10); // depletes the batch
        $this->assertSame('depleted', InventoryBatch::first()->status);

        $svc->removeLine($this->invoice->refresh(), $line['id']);

        $this->assertSame(10.0, (float) InventoryBatch::first()->quantity_remaining);
        $this->assertSame('active', InventoryBatch::first()->status);
        $this->assertSame('0.00', (string) $this->invoice->refresh()->total);
        $this->assertSame([], $this->invoice->line_items);
        $this->assertSame(1, InventoryMovement::where('type', 'return')->count());
    }

    #[Test]
    public function insufficientStockControlledItemsAndIssuedInvoicesAreRefused(): void
    {
        $svc = app(InvoiceMedicationService::class);
        try {
            $svc->addLine($this->invoice, $this->item, 11);
            $this->fail('expected insufficient stock');
        } catch (InsufficientStockException) {
        }
        $this->assertSame([], $this->invoice->refresh()->line_items);

        $controlled = InventoryItem::forceCreate(['organization_id' => $this->org->id, 'code' => 'C1', 'name' => 'Opioid', 'type' => 'controlled_substance', 'default_unit' => 'pcs', 'sale_price' => 5, 'is_controlled' => true, 'is_active' => true]);
        $this->expectException(\DomainException::class);
        $svc->addLine($this->invoice, $controlled, 1);
    }

    #[Test]
    public function aNonDraftInvoiceCannotBeChanged(): void
    {
        $this->invoice->forceFill(['status' => 'issued'])->save();
        $this->expectException(\DomainException::class);
        app(InvoiceMedicationService::class)->addLine($this->invoice, $this->item, 1);
    }
}
