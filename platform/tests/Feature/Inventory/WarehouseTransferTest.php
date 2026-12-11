<?php

namespace Tests\Feature\Inventory;

use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Inventory\StockMovementReport;
use App\Domain\Inventory\WarehouseStockService;
use App\Models\InventoryBatch;
use App\Models\InventoryMovement;
use App\Models\Organization;
use App\Services\InventoryService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\TenderFixtures;
use Tests\TestCase;

class WarehouseTransferTest extends TestCase
{
    use TenderFixtures, UsesRlsRole;

    private Organization $org;

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = $this->makeOrg('Ambulanta');
        $this->actingAs($this->makeUser('skladiste@example.test'));
        app(TenantContext::class)->setTenant($this->org);
    }

    private function receive(string $batch, float $qty, ?int $warehouseId, ?string $expiry = null, string $code = 'MED-1'): InventoryBatch
    {
        $item = $this->makeItem($this->org, $code);

        return app(InventoryService::class)->receiveStock((string) $this->org->id, (string) $item->id, $qty, $batch, $expiry, 2.5, warehouseId: $warehouseId !== null ? (string) $warehouseId : null);
    }

    #[Test]
    public function transferMovesStockAndKeepsBatchNumberAndExpiry(): void
    {
        $central = $this->makeWarehouse($this->org, 'CEN', 'central');
        $clinic = $this->makeWarehouse($this->org, 'AMB', 'unit');
        $expiry = now()->addMonths(6)->toDateString();
        $batch = $this->receive('LOT-7', 10, $central->id, $expiry);

        $result = app(WarehouseStockService::class)->transfer($this->org->id, $batch->inventory_item_id, $central->id, $clinic->id, 4, null, 'dopuna ambulante');

        $this->assertSame(6.0, (float) $batch->fresh()->quantity_remaining);
        $target = InventoryBatch::query()->where('warehouse_id', $clinic->id)->firstOrFail();
        $this->assertSame('LOT-7', $target->batch_number);
        $this->assertSame($expiry, $target->expiry_date->toDateString());
        $this->assertSame(4.0, (float) $target->quantity_remaining);

        $moves = InventoryMovement::query()->where('transfer_ref', $result['ref'])->orderBy('id')->get();
        $this->assertCount(2, $moves);
        $this->assertSame(0.0, (float) $moves->sum('quantity'), 'a transfer is a zero-sum pair in the ledger');
        $this->assertSame([$central->id, $central->id], $moves->pluck('source_warehouse_id')->all());
        $this->assertSame([$clinic->id, $clinic->id], $moves->pluck('destination_warehouse_id')->all());
        $this->assertSame('dopuna ambulante', $moves->first()->reason);
    }

    #[Test]
    public function aSecondTransferTopsUpTheSameBatchInTheDestination(): void
    {
        $central = $this->makeWarehouse($this->org, 'CEN', 'central');
        $clinic = $this->makeWarehouse($this->org, 'AMB');
        $batch = $this->receive('LOT-1', 10, $central->id);
        $service = app(WarehouseStockService::class);

        $service->transfer($this->org->id, $batch->inventory_item_id, $central->id, $clinic->id, 3);
        $service->transfer($this->org->id, $batch->inventory_item_id, $central->id, $clinic->id, 2);

        $this->assertSame(1, InventoryBatch::query()->where('warehouse_id', $clinic->id)->count());
        $this->assertSame(5.0, (float) InventoryBatch::query()->where('warehouse_id', $clinic->id)->value('quantity_remaining'));
        $this->assertSame(['clinic' => 5.0, 'central' => 5.0], [
            'clinic' => $service->stockByWarehouse($this->org->id, $batch->inventory_item_id)[$clinic->id],
            'central' => $service->stockByWarehouse($this->org->id, $batch->inventory_item_id)[$central->id],
        ]);
    }

    #[Test]
    public function overTransferAndExpiredStockAreRejectedWithoutChangingAnything(): void
    {
        $central = $this->makeWarehouse($this->org, 'CEN', 'central');
        $clinic = $this->makeWarehouse($this->org, 'AMB');
        $service = app(WarehouseStockService::class);

        $batch = $this->receive('LOT-OK', 5, $central->id);
        try {
            $service->transfer($this->org->id, $batch->inventory_item_id, $central->id, $clinic->id, 6);
            $this->fail('over-transfer must fail');
        } catch (InsufficientStockException) {
            $this->assertSame(5.0, (float) $batch->fresh()->quantity_remaining, 'a failed transfer changes nothing');
        }

        $expired = $this->receive('LOT-OLD', 5, $central->id, now()->subDay()->toDateString(), 'MED-2');
        try {
            $service->transfer($this->org->id, $expired->inventory_item_id, $central->id, $clinic->id, 1);
            $this->fail('an expired batch must not be transferable');
        } catch (InsufficientStockException) {
            $this->assertSame(0, InventoryMovement::query()->where('type', 'transfer')->count());
        }
    }

    #[Test]
    public function recalledStockAndSameWarehouseAreRefused(): void
    {
        $central = $this->makeWarehouse($this->org, 'CEN', 'central');
        $clinic = $this->makeWarehouse($this->org, 'AMB');
        $service = app(WarehouseStockService::class);
        $batch = $this->receive('LOT-REC', 5, $central->id);
        $batch->update(['status' => 'recalled']);

        try {
            $service->transfer($this->org->id, $batch->inventory_item_id, $central->id, $clinic->id, 1);
            $this->fail('recalled batch must not be transferable');
        } catch (InsufficientStockException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(\InvalidArgumentException::class);
        $service->transfer($this->org->id, $batch->inventory_item_id, $central->id, $central->id, 1);
    }

    #[Test]
    public function transferIsIdempotentPerKey(): void
    {
        $central = $this->makeWarehouse($this->org, 'CEN', 'central');
        $clinic = $this->makeWarehouse($this->org, 'AMB');
        $batch = $this->receive('LOT-1', 10, $central->id);
        $service = app(WarehouseStockService::class);

        $first = $service->transfer($this->org->id, $batch->inventory_item_id, $central->id, $clinic->id, 4, null, null, 'req-1');
        $retry = $service->transfer($this->org->id, $batch->inventory_item_id, $central->id, $clinic->id, 4, null, null, 'req-1');

        $this->assertSame($first['ref'], $retry['ref']);
        $this->assertSame(6.0, (float) $batch->fresh()->quantity_remaining);
        $this->assertSame(2, InventoryMovement::query()->where('type', 'transfer')->count());
    }

    #[Test]
    public function legacyBatchesWithoutWarehouseBelongToTheDefaultWarehouse(): void
    {
        $default = app(WarehouseStockService::class)->defaultWarehouse($this->org->id);
        $clinic = $this->makeWarehouse($this->org, 'AMB');
        $legacy = $this->receive('LEGACY', 8, null);
        $this->assertNull($legacy->warehouse_id);

        app(WarehouseStockService::class)->transfer($this->org->id, $legacy->inventory_item_id, $default->id, $clinic->id, 3);

        $this->assertSame($default->id, $legacy->fresh()->warehouse_id, 'the legacy batch is claimed by the default warehouse');
        $this->assertSame(5.0, (float) $legacy->fresh()->quantity_remaining);
    }

    #[Test]
    public function aBatchCannotPointToAnotherOrganizationsWarehouse(): void
    {
        $other = $this->makeOrg('Druga');
        $foreign = $this->makeWarehouse($other, 'TUDJE');
        $item = $this->makeItem($this->org);

        $this->expectException(QueryException::class);
        DB::transaction(fn () => InventoryBatch::forceCreate([
            'organization_id' => $this->org->id, 'inventory_item_id' => $item->id, 'warehouse_id' => $foreign->id,
            'batch_number' => 'X', 'quantity_received' => 1, 'quantity_remaining' => 1, 'status' => 'active',
        ]));
    }

    #[Test]
    public function transferBetweenOrganizationsWarehousesIsRefused(): void
    {
        $mine = $this->makeWarehouse($this->org, 'MINE');
        $other = $this->makeOrg('Druga');
        $foreign = $this->makeWarehouse($other, 'TUDJE');
        $batch = $this->receive('LOT-1', 5, $mine->id);

        $this->expectException(\InvalidArgumentException::class);
        app(WarehouseStockService::class)->transfer($this->org->id, $batch->inventory_item_id, $mine->id, $foreign->id, 1);
    }

    #[Test]
    public function warehousesAreInvisibleAcrossTenantsUnderRls(): void
    {
        $other = $this->makeOrg('Druga');
        $this->makeWarehouse($this->org, 'A');
        $this->makeWarehouse($other, 'B');

        $this->actAsAppRole();
        $this->setDbContext($this->org->id);
        $this->assertSame(['A'], DB::table('warehouses')->pluck('code')->all());
        $this->setDbContext($other->id);
        $this->assertSame(['B'], DB::table('warehouses')->pluck('code')->all());
        $this->setDbContext(null);
        $this->assertSame(0, DB::table('warehouses')->count());
    }

    #[Test]
    public function movementReportFiltersByWarehouseAndRendersAPdf(): void
    {
        $central = $this->makeWarehouse($this->org, 'CEN', 'central');
        $clinic = $this->makeWarehouse($this->org, 'AMB');
        $other = $this->makeWarehouse($this->org, 'DRG');
        $batch = $this->receive('LOT-1', 10, $central->id);
        $service = app(WarehouseStockService::class);
        $service->transfer($this->org->id, $batch->inventory_item_id, $central->id, $clinic->id, 4);

        $report = app(StockMovementReport::class);
        $this->assertCount(2, $report->rows(['warehouse_id' => $clinic->id]));
        $this->assertCount(0, $report->rows(['warehouse_id' => $other->id]));
        $this->assertSame('LOT-1', $report->rows(['type' => 'transfer'])->first()['batch_number']);

        $pdf = $report->render($this->org, []);
        $this->assertStringStartsWith('%PDF', $pdf);
    }

    #[Test]
    public function movementReportOnlyShowsTheCurrentOrganization(): void
    {
        $other = $this->makeOrg('Druga');
        $otherItem = $this->makeItem($other, 'TUDJ');
        InventoryMovement::forceCreate(['organization_id' => $other->id, 'inventory_item_id' => $otherItem->id, 'type' => 'receipt', 'quantity' => 1, 'performed_by' => auth()->id(), 'occurred_at' => now()]);
        $mine = $this->makeWarehouse($this->org, 'A');
        $this->receive('LOT-1', 3, $mine->id);

        $rows = app(StockMovementReport::class)->rows();
        $this->assertCount(1, $rows);
        $this->assertSame('LOT-1', $rows->first()['batch_number']);
    }
}
