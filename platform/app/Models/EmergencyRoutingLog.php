<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmergencyRoutingLog extends BaseModel
{
    protected $table = 'emergency_routing_log';

    protected $fillable = [
        'emergency_case_id',
        'organization_id',
        'distance_km',
        'estimated_duration_min',
        'has_species_capability',
        'has_emergency_capability',
        'has_duty_shift',
        'result',
        'contacted_at',
        'responded_at',
        'notes',
    ];

    protected $casts = [
        'distance_km' => 'decimal:2',
        'contacted_at' => 'datetime',
        'responded_at' => 'datetime',
    ];

    public function emergencyCase(): BelongsTo
    {
        return $this->belongsTo(EmergencyCase::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
