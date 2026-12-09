<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ServiceResource extends BaseModel
{
    protected $table = 'service_resources';

    protected $fillable = [
        'service_id',
        'resource_type',
        'resource_id',
        'role',
        'is_required',
        'quantity',
    ];

    protected $casts = [
        'is_required' => 'boolean',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function resource(): MorphTo
    {
        return $this->morphTo('resource', 'resource_type', 'resource_id');
    }
}
