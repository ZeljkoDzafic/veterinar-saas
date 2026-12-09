<?php

namespace App\Services;

use App\Models\InventoryBatch;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Medication;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InventoryService
{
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
        ?string $notes = null
    ): InventoryBatch {
        return DB::transaction(function () use ($organizationId, $itemId, $quantity, $batchNumber, $expiryDate, $unitCost, $supplierName, $invoiceRef, $storageConditions, $notes) {
            $item = InventoryItem::where('organization_id', $organizationId)
                ->where('id', $itemId)
                ->firstOrFail();

            $batch = InventoryBatch::create([
                'organization_id' => $organizationId,
                'inventory_item_id' => $itemId,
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
                'quantity' => $quantity,
                'unit' => $item->default_unit,
                'unit_cost' => $unitCost,
                'performed_by' => auth()->id(),
                'occurred_at' => now(),
            ]);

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
        ?string $reason = null
    ): array {
        return DB::transaction(function () use ($organizationId, $itemId, $quantity, $batchId, $animalId, $encounterId, $reason) {
            $item = InventoryItem::where('organization_id', $organizationId)
                ->where('id', $itemId)
                ->firstOrFail();

            $batches = $item->batches()
                ->where('status', 'active')
                ->where('quantity_remaining', '>', 0)
                ->orderBy('expiry_date')
                ->get();

            if ($batchId) {
                $batches = $batches->where('id', $batchId);
            }

            if ($batches->isEmpty()) {
                throw new \Exception('Nema dostupnih batch-eva za izdavanje');
            }

            $remaining = $quantity;
            $movements = [];

            foreach ($batches as $batch) {
                if ($remaining <= 0) {
                    break;
                }

                $available = $batch->quantity_remaining;
                $toDispense = min($remaining, $available);

                $batch->decrement('quantity_remaining', $toDispense);
                if ($batch->quantity_remaining <= 0) {
                    $batch->update(['status' => 'depleted']);
                }

                $movement = InventoryMovement::create([
                    'organization_id' => $organizationId,
                    'inventory_item_id' => $itemId,
                    'batch_id' => $batch->id,
                    'type' => 'dispense',
                    'quantity' => -$toDispense,
                    'unit' => $item->default_unit,
                    'unit_cost' => $batch->unit_cost,
                    'related_animal_id' => $animalId,
                    'related_encounter_id' => $encounterId,
                    'performed_by' => auth()->id(),
                    'reason' => $reason,
                    'occurred_at' => now(),
                ]);

                $movements[] = $movement;
                $remaining -= $toDispense;
            }

            if ($remaining > 0) {
                throw new \Exception("Nedovoljno zaliha. Nedostaje {$remaining} {$item->default_unit}");
            }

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
                'days_until_expiry' => now()->diffInDays($batch->expiry_date, false),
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
