<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryItem extends BaseModel
{
    use SoftDeletes;

    protected $table = 'inventory_items';

    protected $fillable = [
        'organization_id',
        'code',
        'name',
        'name_localized',
        'type',
        'manufacturer',
        'atc_vet_code',
        'active_ingredient',
        'concentration',
        'form',
        'pack_size',
        'target_species',
        'indications',
        'contraindications',
        'withdrawal_times',
        'requires_cold_chain',
        'is_controlled',
        'controlled_schedule',
        'requires_batch_tracking',
        'requires_expiry_tracking',
        'min_stock_level',
        'reorder_level',
        'reorder_quantity',
        'default_unit',
        'purchase_price',
        'sale_price',
        'vat_rate',
        'currency',
        'supplier_ids',
        'is_active',
    ];

    protected $casts = [
        'name_localized' => 'array',
        'target_species' => 'array',
        'indications' => 'array',
        'contraindications' => 'array',
        'withdrawal_times' => 'array',
        'supplier_ids' => 'array',
        'min_stock_level' => 'decimal:3',
        'reorder_level' => 'decimal:3',
        'reorder_quantity' => 'decimal:3',
        'purchase_price' => 'decimal:4',
        'sale_price' => 'decimal:2',
        'vat_rate' => 'decimal:2',
    ];

    public function batches(): HasMany
    {
        return $this->hasMany(InventoryBatch::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function suppliers(): BelongsToMany
    {
        return $this->belongsToMany(InventorySupplier::class, 'inventory_item_supplier')
            ->withPivot('supplier_sku', 'unit_cost', 'lead_time_days')
            ->withTimestamps();
    }

    public function getTotalStock(): float
    {
        return $this->batches()
            ->where('status', 'active')
            ->sum('quantity_remaining');
    }

    public function isLowStock(): bool
    {
        return $this->getTotalStock() <= $this->min_stock_level;
    }

    public function needsReorder(): bool
    {
        return $this->getTotalStock() <= $this->reorder_level;
    }

    public function getActiveBatches(): Collection
    {
        return $this->batches()
            ->where('status', 'active')
            ->where('quantity_remaining', '>', 0)
            ->orderBy('expiry_date')
            ->get();
    }

    public function getExpiringBatches(int $days = 30): Collection
    {
        return $this->batches()
            ->where('status', 'active')
            ->where('expiry_date', '<=', now()->addDays($days))
            ->where('expiry_date', '>=', now())
            ->orderBy('expiry_date')
            ->get();
    }

    public function calculateCriDose(float $weightKg, float $rateMgKgMin, float $concentrationMgMl): float
    {
        // Calculate ml/hr for CRI
        // dose (mg/hr) = weight (kg) * rate (mg/kg/min) * 60
        // volume (ml/hr) = dose (mg/hr) / concentration (mg/ml)
        $doseMgHr = $weightKg * $rateMgKgMin * 60;

        return round($doseMgHr / $concentrationMgMl, 2);
    }
}
