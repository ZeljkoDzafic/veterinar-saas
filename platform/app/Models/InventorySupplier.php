<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class InventorySupplier extends BaseModel
{
    protected $table = 'inventory_suppliers';

    protected $fillable = [
        'organization_id',
        'name',
        'contact_person',
        'email',
        'phone',
        'address',
        'city',
        'country_code',
        'vat_number',
        'payment_terms_days',
        'currency',
        'bank_details',
        'is_preferred',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'bank_details' => 'array',
        'notes' => 'array',
    ];

    public function items(): BelongsToMany
    {
        return $this->belongsToMany(InventoryItem::class, 'inventory_item_supplier')
            ->withPivot('supplier_sku', 'unit_cost', 'lead_time_days')
            ->withTimestamps();
    }

    public function getActiveItems(): Collection
    {
        return $this->items()->where('inventory_items.is_active', true)->get();
    }
}
