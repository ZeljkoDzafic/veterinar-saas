<?php

namespace App\Services;

use App\Domain\Events\OutboxEventRecorder;
use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Models\InventoryBatch;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Medication;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    public function __construct(private OutboxEventRecorder $outbox) {}

    public function receiveStock(
        string $organizationId,
        string $itemId,
        float $quantity,
        string $batchNumber,
        ?string $expiryDate = null,
        ?float $unitCost = null,
        ?string $supplierName = null,
        ?string $invoiceRef = null,
        ?array $storageConditions = null,
        ?string $notes = null,
        ?string $idempotencyKey = null,
        ?string $warehouseId = null
    ): InventoryBatch {
        return DB::transaction(function () use ($organizationId, $itemId, $quantity, $batchNumber, $expiryDate, $unitCost, $supplierName, $invoiceRef, $storageConditions, $notes, $idempotencyKey, $warehouseId) {
            $item = InventoryItem::where('organization_id', $organizationId)
                ->where('id', $itemId)
                ->firstOrFail();

            // VS-005: retry prijema istog batch-a vraća postojeći batch bez nove
            // ledger posljedice (batch_number je unikatan po ordinaciji+artiklu).
            $existing = InventoryBatch::where('organization_id', $organizationId)
                ->where('inventory_item_id', $itemId)
                ->where('batch_number', $batchNumber)
                ->when($warehouseId !== null, fn ($q) => $q->where('warehouse_id', $warehouseId))
                ->first();

            if ($existing) {
                return $existing;
            }

            $batch = InventoryBatch::create([
                'organization_id' => $organizationId,
                'inventory_item_id' => $itemId,
                'warehouse_id' => $warehouseId,
                'batch_number' => $batchNumber,
                'expiry_date' => $expiryDate,
                'quantity_received' => $quantity,
                'quantity_remaining' => $quantity,
                'unit_cost' => $unitCost,
                'supplier_name' => $supplierName,
                'invoice_ref' => $invoiceRef,
                'storage_conditions' => $storageConditions,
                'notes' => $notes,
                'status' => 'active',
            ]);

            InventoryMovement::create([
                'organization_id' => $organizationId,
                'inventory_item_id' => $itemId,
                'batch_id' => $batch->id,
                'type' => 'receipt',
                'destination_warehouse_id' => $warehouseId,
                'quantity' => $quantity,
                'unit' => $item->default_unit,
                'unit_cost' => $unitCost,
                'performed_by' => auth()->id(),
                'idempotency_key' => $idempotencyKey !== null && $idempotencyKey !== '' ? "receipt:{$idempotencyKey}" : null,
                'occurred_at' => now(),
            ]);

            $this->outbox->record(
                $organizationId,
                'stock.received',
                InventoryBatch::class,
                $batch->id,
                ['item_id' => $itemId, 'batch_number' => $batchNumber, 'quantity' => $quantity]
            );

            return $batch;
        });
    }

    public function dispenseStock(
        string $organizationId,
        string $itemId,
        float $quantity,
        ?string $batchId = null,
        ?string $animalId = null,
        ?string $encounterId = null,
        ?string $reason = null,
        ?string $idempotencyKey = null,
        ?string $warehouseId = null
    ): array {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Količina utroška mora biti pozitivna.');
        }

        return DB::transaction(function () use ($organizationId, $itemId, $quantity, $batchId, $animalId, $encounterId, $reason, $idempotencyKey, $warehouseId) {
            // VS-005: retry sa istim ključem vraća već nastale pokrete — jedna posljedica.
            if ($idempotencyKey) {
                $existing = InventoryMovement::where('organization_id', $organizationId)
                    ->where('idempotency_key', 'like', "{$idempotencyKey}:%")
                    ->orderBy('id')
                    ->get();

                if ($existing->isNotEmpty()) {
                    return $existing->all();
                }
            }

            $item = InventoryItem::where('organization_id', $organizationId)
                ->where('id', $itemId)
                ->firstOrFail();

            // Zaključaj batch redove — paralelni utrošak ne može oboje pročitati istu zalihu.
            $batches = $item->batches()
                ->where('status', 'active')
                ->where('quantity_remaining', '>', 0)
                ->when($batchId, fn ($q) => $q->where('id', $batchId))
                // null = bez ogranicenja na skladiste (stari tokovi); sa skladistem se trosi samo iz njega.
                ->when($warehouseId !== null, fn ($q) => $q->where('warehouse_id', $warehouseId))
                ->orderBy('expiry_date')
                ->lockForUpdate()
                ->get();

            if ($batches->isEmpty()) {
                throw new InsufficientStockException('Nema dostupnih batch-eva za izdavanje.');
            }

            $available = (float) $batches->sum('quantity_remaining');
            if ($available < $quantity) {
                throw new InsufficientStockException('Nedovoljno zaliha. Nedostaje '.($quantity - $available)." {$item->default_unit}");
            }

            $remaining = $quantity;
            $movements = [];

            foreach ($batches as $batch) {
                if ($remaining <= 0) {
                    break;
                }

                $toDispense = min($remaining, (float) $batch->quantity_remaining);

                $batch->decrement('quantity_remaining', $toDispense);
                if ((float) $batch->quantity_remaining <= 0) {
                    $batch->update(['status' => 'depleted']);
                }

                $movement = InventoryMovement::create([
                    'organization_id' => $organizationId,
                    'inventory_item_id' => $itemId,
                    'batch_id' => $batch->id,
                    'type' => 'dispense',
                    'source_warehouse_id' => $batch->warehouse_id,
                    'quantity' => -$toDispense,
                    'unit' => $item->default_unit,
                    'unit_cost' => $batch->unit_cost,
                    'related_animal_id' => $animalId,
                    'related_encounter_id' => $encounterId,
                    'performed_by' => auth()->id(),
                    'reason' => $reason,
                    'idempotency_key' => $idempotencyKey !== null && $idempotencyKey !== '' ? "{$idempotencyKey}:{$batch->id}" : null,
                    'occurred_at' => now(),
                ]);

                $movements[] = $movement;
                $remaining -= $toDispense;
            }

            $this->outbox->record(
                $organizationId,
                'stock.dispensed',
                InventoryItem::class,
                $item->id,
                [
                    'quantity' => $quantity,
                    'movement_ids' => array_column($movements, 'id'),
                    'animal_id' => $animalId,
                    'idempotency_key' => $idempotencyKey,
                ]
            );

            return $movements;
        });
    }

    public function calculateCri(
        float $weightKg,
        string $drugName,
        float $rateMgKgMin,
        float $concentrationMgMl,
        string $fluidType = 'NaCl 0.9%',
        float $fluidRateMlH = 10
    ): array {
        // Dose in mg/hr = weight (kg) * rate (mg/kg/min) * 60
        $doseMgHr = $weightKg * $rateMgKgMin * 60;

        // Volume of drug needed per hour (ml/hr)
        $drugVolumeMlHr = $doseMgHr / $concentrationMgMl;

        // Total fluid volume per hour
        $totalVolumeMlHr = $fluidRateMlH + $drugVolumeMlHr;

        // Drug amount to add to 500ml bag
        $bagVolume = 500; // ml
        $hoursPerBag = $bagVolume / $totalVolumeMlHr;
        $drugToAddMl = $drugVolumeMlHr * $hoursPerBag;
        $drugToAddMg = $drugToAddMl * $concentrationMgMl;

        return [
            'drug' => $drugName,
            'weight_kg' => $weightKg,
            'rate_mg_kg_min' => $rateMgKgMin,
            'concentration_mg_ml' => $concentrationMgMl,
            'fluid_type' => $fluidType,
            'fluid_rate_ml_h' => $fluidRateMlH,
            'dose_mg_hr' => round($doseMgHr, 2),
            'drug_volume_ml_hr' => round($drugVolumeMlHr, 4),
            'total_volume_ml_hr' => round($totalVolumeMlHr, 2),
            'bag_volume_ml' => $bagVolume,
            'hours_per_bag' => round($hoursPerBag, 1),
            'drug_to_add_ml' => round($drugToAddMl, 2),
            'drug_to_add_mg' => round($drugToAddMg, 2),
            'compatibility' => $this->checkCompatibility($drugName, $fluidType),
        ];
    }

    public function checkLowStock(string $organizationId): Collection
    {
        return InventoryItem::where('organization_id', $organizationId)
            ->where('is_active', true)
            ->where('min_stock_level', '>', 0)
            ->get()
            ->filter(fn ($item) => $item->isLowStock())
            ->map(fn ($item) => [
                'item' => $item,
                'current_stock' => $item->getTotalStock(),
                'min_level' => $item->min_stock_level,
                'reorder_level' => $item->reorder_level,
                'reorder_qty' => $item->reorder_quantity,
            ]);
    }

    public function checkExpiringSoon(string $organizationId, int $days = 30): Collection
    {
        return InventoryBatch::where('organization_id', $organizationId)
            ->where('status', 'active')
            ->where('expiry_date', '<=', now()->addDays($days))
            ->where('expiry_date', '>=', now())
            ->where('quantity_remaining', '>', 0)
            ->with('inventoryItem')
            ->orderBy('expiry_date')
            ->get()
            ->map(fn ($batch) => [
                'batch' => $batch,
                'item' => $batch->inventoryItem,
                'days_until_expiry' => (int) now()->diffInDays($batch->expiry_date, false),
                'quantity_remaining' => $batch->quantity_remaining,
            ]);
    }

    public function checkRecalls(string $organizationId): Collection
    {
        return InventoryBatch::where('organization_id', $organizationId)
            ->where('status', 'recalled')
            ->where('quantity_remaining', '>', 0)
            ->with('inventoryItem')
            ->get()
            ->map(fn ($batch) => [
                'batch' => $batch,
                'item' => $batch->inventoryItem,
                'quantity_remaining' => $batch->quantity_remaining,
            ]);
    }

    protected function checkCompatibility(string $drug, string $fluid): array
    {
        // Simplified compatibility matrix - in production use a proper database
        $incompatible = [
            'furosemide' => ['calcium', 'bicarbonate'],
            'amphotericin' => ['normal_saline'],
            'insulin' => ['dextrose'], // actually compatible but special handling
        ];

        $drugLower = strtolower($drug);
        $fluidLower = strtolower($fluid);

        $warnings = [];
        foreach ($incompatible as $drugKey => $fluids) {
            if (str_contains($drugLower, $drugKey)) {
                foreach ($fluids as $fluidKey) {
                    if (str_contains($fluidLower, $fluidKey)) {
                        $warnings[] = "Potencijalna nekompatibilnost: {$drug} sa {$fluid}";
                    }
                }
            }
        }

        return [
            'compatible' => empty($warnings),
            'warnings' => $warnings,
        ];
    }

    public function getMedicationCost(Medication $medication): float
    {
        if (! $medication->batch_number) {
            return 0;
        }

        $batch = InventoryBatch::where('batch_number', $medication->batch_number)
            ->where('organization_id', $medication->organization_id)
            ->first();

        if (! $batch) {
            return 0;
        }

        $totalDose = $medication->calculateTotalDose();
        if ($totalDose <= 0) {
            return 0;
        }

        // Cost per unit
        $costPerUnit = $batch->unit_cost ?? 0;

        return round($totalDose * $costPerUnit, 2);
    }
}
