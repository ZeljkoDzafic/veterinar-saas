<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarketplaceItem extends BaseModel
{
    protected $table = 'marketplace_items';

    protected $fillable = [
        'organization_id',
        'directory_listing_id',
        'type',
        'code',
        'name',
        'description',
        'category',
        'tags',
        'price',
        'currency',
        'vat_rate',
        'images',
        'attributes',
        'requires_prescription',
        'is_active',
        'is_featured',
        'stock_quantity',
        'min_order_quantity',
        'max_order_quantity',
        'shipping_info',
        'published_at',
    ];

    protected $casts = [
        'name' => 'array',
        'description' => 'array',
        'category' => 'array',
        'tags' => 'array',
        'images' => 'array',
        'attributes' => 'array',
        'shipping_info' => 'array',
        'published_at' => 'datetime',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function directoryListing(): BelongsTo
    {
        return $this->belongsTo(DirectoryListing::class);
    }

    public function locales(): HasMany
    {
        return $this->hasMany(MarketplaceItemLocale::class);
    }

    public function isInStock(): bool
    {
        return $this->stock_quantity === null || $this->stock_quantity > 0;
    }

    public function decrementStock(int $quantity): void
    {
        if ($this->stock_quantity !== null) {
            $this->decrement('stock_quantity', $quantity);
        }
    }
}
