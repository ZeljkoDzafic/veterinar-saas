<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppointmentResource extends BaseModel
{
    protected $table = 'appointment_resources';

    protected $fillable = [
        'organization_id',
        'appointment_id',
        'resource_type',
        'resource_id',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function practitioner(): BelongsTo
    {
        return $this->belongsTo(Practitioner::class, 'resource_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'resource_id');
    }
}
