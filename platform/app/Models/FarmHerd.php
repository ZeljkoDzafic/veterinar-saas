<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class FarmHerd extends BaseModel
{
    use SoftDeletes;

    protected $table = 'farm_herds';

    protected $fillable = [
        'organization_id',
        'farm_id',
        'species_id',
        'name',
        'head_count',
        'is_active',
    ];

    protected $casts = [
        'head_count' => 'integer',
        'is_active' => 'boolean',
    ];

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function species(): BelongsTo
    {
        return $this->belongsTo(Species::class);
    }
}
