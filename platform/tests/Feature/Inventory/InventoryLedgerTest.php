<?php

namespace Tests\Feature\Inventory;

use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Models\Animal;
use App\Models\InventoryBatch;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\Species;
use App\Models\User;
use App\Services\InventoryService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class InventoryLedgerTest extends TestCase
{
    protected Organization $orgA;

    protected Organization $orgB;

    protected InventoryItem $itemA;

    protected InventoryService $inventory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->inventory = app(InventoryService::class);
        $this->actingAs(User::forceCreate([
            'first_name' => 'Tehničar',
            'last_name' => 'A',
            'email' => 'tech-a@example.test',
            'password' => bcrypt('password'),
            'status' => 'active',
        ]));

        $this->orgA = Organization::forceCreate([
            'name' => 'Ordinacija A',
            'slug' => 'ledger-a',
            'status' => 'active',
        ]);
        $this->orgB = Organization::forceCreate([
            'name' => 'Ordinacija B',
            'slug' => 'ledger-b',
            'status' => 'active',
        ]);

        $this->itemA = InventoryItem::forceCreate([
            'organization_id' => $this->orgA->id,
            'code' => 'MED-001',
            'name' => 'Antibiotik',
            'type' => 'medication',
            'default_unit' => 'pcs',
            'is_active' => true,
        ]);

        app(TenantContext::class)->setTenant($this->orgA);
    }

    #[Test]
    public function dispenseRetryWithSameIdempotencyKeyAppliesOnce(): void
    {
        $batch = $this->inventory->receiveStock(
            (string) $this->orgA->id, (string) $this->itemA->id, 10, 'BATCH-1', null, 5.0
        );

        $first = $this->inventory->dispenseStock(
            (string) $this->orgA->id, (string) $this->itemA->id, 4, null, null, null, 'Terapija', 'dispense-42'
        );
        $retry = $this->inventory->dispenseStock(
            (string) $this->orgA->id, (string) $this->itemA->id, 4, null, null, null, 'Terapija', 'dispense-42'
        );

        $this->assertSame([$first[0]->id], [$retry[0]->id]);
        $this->assertSame(6.0, (float) $batch->fresh()->quantity_remaining);
        $this->assertSame(1, InventoryMovement::where('type', 'dispense')->count());
        $this->assertSame(-4.0, (float) InventoryMovement::where('type', 'dispense')->first()->quantity);
    }

    #[Test]
    public function receiptRetryForSameBatchReturnsExistingBatch(): void
    {
        $first = $this->inventory->receiveStock(
            (string) $this->orgA->id, (string) $this->itemA->id, 10, 'BATCH-9', null, 5.0, null, null, null, null, 'receipt-1'
        );

        $retry = $this->inventory->receiveStock(
            (string) $this->orgA->id, (string) $this->itemA->id, 10, 'BATCH-9', null, 5.0, null, null, null, null, 'receipt-1'
        );

        $this->assertSame($first->id, $retry->id);
        $this->assertSame(10.0, (float) $retry->fresh()->quantity_remaining);
        $this->assertSame(1, InventoryMovement::where('type', 'receipt')->count());
    }

    #[Test]
    public function dispenseBeyondStockFailsAndPreservesBalance(): void
    {
        $batch = $this->inventory->receiveStock(
            (string) $this->orgA->id, (string) $this->itemA->id, 5, 'BATCH-2', null, 5.0
        );

        try {
            $this->inventory->dispenseStock(
                (string) $this->orgA->id, (string) $this->itemA->id, 8, null, null, null, 'Previše'
            );
            $this->fail('Očekivan InsufficientStockException.');
        } catch (InsufficientStockException) {
            $this->assertSame(5.0, (float) $batch->fresh()->quantity_remaining);
            $this->assertSame(0, InventoryMovement::where('type', 'dispense')->count());
        }
    }

    #[Test]
    public function databaseCheckPreventsNegativeStock(): void
    {
        $batch = $this->inventory->receiveStock(
            (string) $this->orgA->id, (string) $this->itemA->id, 3, 'BATCH-3', null, 5.0
        );

        $this->expectException(QueryException::class);

        DB::table('inventory_batches')->where('id', $batch->id)->update(['quantity_remaining' => -1]);
    }

    #[Test]
    public function tenantBCannotReadLedgerOrInvoiceAndCannotDispenseTenantAItem(): void
    {
        $this->inventory->receiveStock(
            (string) $this->orgA->id, (string) $this->itemA->id, 10, 'BATCH-4', null, 5.0
        );

        $species = Species::create([
            'code' => 'EQUINE',
            'category' => 'equine',
            'name' => ['bs' => 'Konj'],
        ]);
        $owner = Owner::forceCreate([
            'organization_id' => $this->orgA->id,
            'first_name' => 'Pero',
            'last_name' => 'A',
            'is_active' => true,
        ]);
        $animal = Animal::forceCreate([
            'organization_id' => $this->orgA->id,
            'owner_id' => $owner->id,
            'species_id' => $species->id,
            'name' => 'Dorato',
            'sex' => 'male',
            'status' => 'active',
        ]);
        $invoice = Invoice::forceCreate([
            'organization_id' => $this->orgA->id,
            'owner_id' => $owner->id,
            'animal_id' => $animal->id,
            'invoice_number' => 'INV-A-001',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'line_items' => [],
            'status' => 'draft',
        ]);

        app(TenantContext::class)->setTenant($this->orgB);

        $this->assertSame(0, InventoryMovement::query()->count());
        $this->assertSame(0, InventoryBatch::query()->count());
        $this->assertNull(Invoice::query()->find($invoice->id));

        $this->expectException(ModelNotFoundException::class);

        $this->inventory->dispenseStock(
            (string) $this->orgB->id, (string) $this->itemA->id, 1, null, null, null, 'Tuđa zaliha'
        );
    }
}
