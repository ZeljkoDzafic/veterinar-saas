<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryBatch extends BaseModel
{
    protected $table = 'inventory_batches';

    protected $fillable = [
        'organization_id',
        'inventory_item_id',
        'warehouse_id',
        'batch_number',
        'manufacture_date',
        'expiry_date',
        'quantity_received',
        'quantity_remaining',
        'unit_cost',
        'supplier_name',
        'supplier_batch_ref',
        'invoice_ref',
        'status',
        'storage_conditions',
        'notes',
    ];

    protected $casts = [
        'manufacture_date' => 'date',
        'expiry_date' => 'date',
        'quantity_received' => 'decimal:3',
        'quantity_remaining' => 'decimal:3',
        'unit_cost' => 'decimal:4',
        'storage_conditions' => 'array',
    ];

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function isExpired(): bool
    {
        return $this->expiry_date !== null && $this->expiry_date->isPast();
    }

    public function isExpiringSoon(int $days = 30): bool
    {
        return $this->expiry_date !== null && $this->expiry_date->lte(now()->addDays($days));
    }

    public function isDepleted(): bool
    {
        return $this->quantity_remaining <= 0;
    }

    public function consume(float $quantity, User $user, array $context = []): void
    {
        if ($this->quantity_remaining < $quantity) {
            throw new \Exception('Insufficient stock in batch');
        }

        $this->decrement('quantity_remaining', $quantity);

        if ($this->isDepleted()) {
            $this->update(['status' => 'depleted']);
        }

        InventoryMovement::create(array_merge([
            'organization_id' => $this->organization_id,
            'inventory_item_id' => $this->inventory_item_id,
            'batch_id' => $this->id,
            'type' => 'dispense',
            'quantity' => -$quantity,
            'unit' => $this->inventoryItem->default_unit,
            'unit_cost' => $this->unit_cost,
            'performed_by' => $user->id,
            'occurred_at' => now(),
        ], $context));
    }
}
