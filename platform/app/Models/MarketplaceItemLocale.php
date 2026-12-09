<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketplaceItemLocale extends BaseModel
{
    protected $table = 'marketplace_item_locales';

    protected $fillable = [
        'marketplace_item_id',
        'locale',
        'name',
        'description',
        'category',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(MarketplaceItem::class);
    }
}
