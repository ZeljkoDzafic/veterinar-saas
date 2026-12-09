<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServicePricing extends BaseModel
{
    protected $table = 'service_pricing';

    protected $fillable = [
        'service_id',
        'organization_id',
        'base_price',
        'currency',
        'vat_rate',
        'price_modifiers',
        'effective_from',
        'effective_until',
        'is_default',
    ];

    protected $casts = [
        'base_price' => 'decimal:2',
        'vat_rate' => 'decimal:2',
        'price_modifiers' => 'array',
        'effective_from' => 'date',
        'effective_until' => 'date',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
