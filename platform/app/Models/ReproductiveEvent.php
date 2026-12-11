<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReproductiveEvent extends BaseModel
{
    use SoftDeletes;

    public const TYPES = ['insemination', 'pregnancy_check', 'calving', 'abortion'];

    protected $table = 'reproductive_events';

    protected $fillable = [
        'organization_id', 'farm_id', 'herd_animal_id', 'event_type', 'event_date',
        'expected_calving_date', 'outcome', 'sire_info', 'recorded_by', 'notes', 'owner_visible',
    ];

    protected $casts = [
        'event_date' => 'date',
        'expected_calving_date' => 'date',
        'owner_visible' => 'boolean',
    ];

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function herdAnimal(): BelongsTo
    {
        return $this->belongsTo(HerdAnimal::class);
    }
}
