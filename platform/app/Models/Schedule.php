<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Schedule extends BaseModel
{
    protected $table = 'schedules';

    protected $fillable = [
        'organization_id',
        'practitioner_id',
        'room_id',
        'name',
        'day_of_week',
        'start_time',
        'end_time',
        'slot_interval_minutes',
        'booking_modes',
        'service_types',
        'is_active',
        'effective_from',
        'effective_until',
        'exceptions',
    ];

    protected $casts = [
        // start_time/end_time su PostgreSQL `time` kolone i ostaju stringovi 'HH:MM:SS' ('time' nije valjan Eloquent cast).
        'booking_modes' => 'array',
        'service_types' => 'array',
        'exceptions' => 'array',
        'effective_from' => 'date',
        'effective_until' => 'date',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function practitioner(): BelongsTo
    {
        return $this->belongsTo(Practitioner::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function generatesSlotsFor(\DateTime $date): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ((int) $date->format('w') !== $this->day_of_week) {
            return false;
        }

        if ($this->effective_from !== null && $date < $this->effective_from) {
            return false;
        }

        if ($this->effective_until !== null && $date > $this->effective_until) {
            return false;
        }

        if ($this->exceptions !== null && $this->exceptions !== [] && in_array($date->format('Y-m-d'), $this->exceptions)) {
            return false;
        }

        return true;
    }
}
