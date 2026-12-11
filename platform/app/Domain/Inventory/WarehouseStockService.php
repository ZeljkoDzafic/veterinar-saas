<?php

namespace App\Domain\Inventory;

use App\Domain\Events\OutboxEventRecorder;
use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Models\InventoryBatch;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Skladista i prenos zalihe izmedju skladista JEDNE organizacije (centralno skladiste -> apoteka ->
 * ambulantno skladiste). Prenos izmedju razlicitih organizacija (tenanta) grupacije NIJE ovdje:
 * zahtijeva zapis o otpremi i prijemu sa potvrdom druge strane i ide kao zaseban zadatak.
 *
 * Prenos je par kretanja u istoj transakciji: -x na seriji izvornog skladista i +x na istoj seriji
 * (isti broj serije i rok) u odredisnom, sa zajednickim transfer_ref. Serija i rok trajanja se ne
 * gube; istekla, povucena (recalled) i karantinska serija se ne prenose.
 */
class WarehouseStockService
{
    public function __construct(private readonly OutboxEventRecorder $outbox) {}

    /** Zadano skladiste organizacije; kreira se kad ne postoji. */
    public function defaultWarehouse(int|string $organizationId): Warehouse
    {
        $existing = Warehouse::query()->where('organization_id', $organizationId)->where('is_default', true)->first();
        if ($existing !== null) {
            return $existing;
        }

        return Warehouse::query()->create([
            'organization_id' => $organizationId,
            'name' => (string) __('inventory.default_warehouse'),
            'code' => 'MAIN',
            'kind' => Warehouse::KIND_UNIT,
            'is_default' => true,
            'is_active' => true,
        ]);
    }

    /**
     * @return array{ref: string, movements: list<InventoryMovement>}
     *
     * @throws InsufficientStockException
     * @throws \InvalidArgumentException
     */
    public function transfer(
        int|string $organizationId,
        int|string $itemId,
        int|string $sourceWarehouseId,
        int|string $destinationWarehouseId,
        float $quantity,
        int|string|null $batchId = null,
        ?string $reason = null,
        ?string $idempotencyKey = null,
    ): array {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException((string) __('inventory.errors.quantity_positive'));
        }
        if ((string) $sourceWarehouseId === (string) $destinationWarehouseId) {
            throw new \InvalidArgumentException((string) __('inventory.errors.same_warehouse'));
        }

        return DB::transaction(function () use ($organizationId, $itemId, $sourceWarehouseId, $destinationWarehouseId, $quantity, $batchId, $reason, $idempotencyKey) {
            if ($idempotencyKey !== null && $idempotencyKey !== '') {
                $existing = InventoryMovement::query()
                    ->where('organization_id', $organizationId)
                    ->where('idempotency_key', 'like', "transfer:{$idempotencyKey}:%")
                    ->orderBy('id')
                    ->get();
                if ($existing->isNotEmpty()) {
                    return ['ref' => (string) $existing->first()->transfer_ref, 'movements' => $existing->all()];
                }
            }

            $item = InventoryItem::query()->where('organization_id', $organizationId)->where('id', $itemId)->firstOrFail();
            $source = $this->activeWarehouse($organizationId, $sourceWarehouseId);
            $destination = $this->activeWarehouse($organizationId, $destinationWarehouseId);

            $batches = $this->transferableBatches($organizationId, $item->id, $source)
                ->when($batchId !== null, fn ($q) => $q->where('id', $batchId))
                ->lockForUpdate()
                ->get();

            /** @var Collection<int, InventoryBatch> $batches */
            $available = (float) $batches->sum('quantity_remaining');
            if ($batches->isEmpty() || $available < $quantity) {
                throw new InsufficientStockException((string) __('inventory.errors.insufficient_at_source', ['missing' => max(0, $quantity - $available), 'unit' => $item->default_unit]));
            }

            $ref = (string) Str::uuid();
            $remaining = $quantity;
            $movements = [];

            foreach ($batches as $batch) {
                if ($remaining <= 0) {
                    break;
                }
                $take = min($remaining, (float) $batch->quantity_remaining);

                // Zatvara se zatecena serija bez skladista (stari redovi pripadaju zadanom skladistu).
                if ($batch->warehouse_id === null) {
                    $batch->warehouse_id = $source->id;
                }
                $batch->quantity_remaining = (float) $batch->quantity_remaining - $take;
                if ($batch->quantity_remaining <= 0) {
                    $batch->status = 'depleted';
                }
                $batch->save();

                $target = $this->destinationBatch($batch, $destination);
                $target->quantity_received = (float) $target->quantity_received + $take;
                $target->quantity_remaining = (float) $target->quantity_remaining + $take;
                $target->status = 'active';
                $target->save();

                foreach ([[-$take, $batch, 'out'], [$take, $target, 'in']] as [$signed, $side, $direction]) {
                    $movements[] = InventoryMovement::query()->create([
                        'organization_id' => $organizationId,
                        'inventory_item_id' => $item->id,
                        'batch_id' => $side->id,
                        'type' => 'transfer',
                        'quantity' => $signed,
                        'unit' => $item->default_unit,
                        'unit_cost' => $batch->unit_cost,
                        'source_warehouse_id' => $source->id,
                        'destination_warehouse_id' => $destination->id,
                        'performed_by' => auth()->id(),
                        'reason' => $reason,
                        'transfer_ref' => $ref,
                        'idempotency_key' => $idempotencyKey !== null && $idempotencyKey !== '' ? "transfer:{$idempotencyKey}:{$direction}:{$side->id}" : null,
                        'occurred_at' => now(),
                    ]);
                }
                $remaining -= $take;
            }

            $this->outbox->record(
                (string) $organizationId,
                'stock.transferred',
                InventoryItem::class,
                $item->id,
                ['quantity' => $quantity, 'source_warehouse_id' => $source->id, 'destination_warehouse_id' => $destination->id, 'transfer_ref' => $ref],
            );

            return ['ref' => $ref, 'movements' => $movements];
        });
    }

    /**
     * Serije artikla koje se mogu prenijeti iz skladista: aktivne, sa zalihom, nisu istekle (stari
     * redovi bez skladista pripadaju zadanom skladistu).
     */
    public function transferableBatches(int|string $organizationId, int|string $itemId, Warehouse $source)
    {
        return InventoryBatch::query()
            ->where('organization_id', $organizationId)
            ->where('inventory_item_id', $itemId)
            ->where('status', 'active')
            ->where('quantity_remaining', '>', 0)
            ->where(fn ($q) => $q->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', now()->toDateString()))
            ->where(fn ($q) => $q->where('warehouse_id', $source->id)->when($source->is_default, fn ($w) => $w->orWhereNull('warehouse_id')))
            ->orderBy('expiry_date')
            ->orderBy('id');
    }

    /** Stanje artikla po skladistu (samo aktivne serije; stari redovi bez skladista idu u zadano). */
    public function stockByWarehouse(int|string $organizationId, int|string $itemId): array
    {
        $default = $this->defaultWarehouse($organizationId);

        $rows = InventoryBatch::query()
            ->where('organization_id', $organizationId)
            ->where('inventory_item_id', $itemId)
            ->where('status', 'active')
            ->selectRaw('COALESCE(warehouse_id, ?) as wid, SUM(quantity_remaining) as qty', [$default->id])
            ->groupBy('wid')
            ->pluck('qty', 'wid');

        return $rows->map(fn ($q) => (float) $q)->all();
    }

    private function activeWarehouse(int|string $organizationId, int|string $warehouseId): Warehouse
    {
        $warehouse = Warehouse::query()->where('organization_id', $organizationId)->where('id', $warehouseId)->first();
        if ($warehouse === null || ! $warehouse->is_active) {
            throw new \InvalidArgumentException((string) __('inventory.errors.warehouse_unavailable'));
        }

        return $warehouse;
    }

    /** Ista serija (isti broj, rok i cijena) u odredisnom skladistu; stari red bez skladista se preuzima. */
    private function destinationBatch(InventoryBatch $from, Warehouse $destination): InventoryBatch
    {
        $existing = InventoryBatch::query()
            ->where('organization_id', $from->organization_id)
            ->where('inventory_item_id', $from->inventory_item_id)
            ->where('batch_number', $from->batch_number)
            ->where(fn ($q) => $q->where('warehouse_id', $destination->id)->when($destination->is_default, fn ($w) => $w->orWhereNull('warehouse_id')))
            ->lockForUpdate()
            ->first();

        if ($existing !== null) {
            $existing->warehouse_id = $destination->id;

            return $existing;
        }

        return InventoryBatch::query()->create([
            'organization_id' => $from->organization_id,
            'inventory_item_id' => $from->inventory_item_id,
            'warehouse_id' => $destination->id,
            'batch_number' => $from->batch_number,
            'manufacture_date' => $from->manufacture_date,
            'expiry_date' => $from->expiry_date,
            'quantity_received' => 0,
            'quantity_remaining' => 0,
            'unit_cost' => $from->unit_cost,
            'supplier_name' => $from->supplier_name,
            'supplier_batch_ref' => $from->supplier_batch_ref,
            'invoice_ref' => $from->invoice_ref,
            'status' => 'active',
            'storage_conditions' => $from->storage_conditions,
        ]);
    }
}
