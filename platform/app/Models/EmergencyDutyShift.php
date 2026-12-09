<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmergencyDutyShift extends BaseModel
{
    protected $table = 'emergency_duty_shifts';

    protected $fillable = [
        'organization_id',
        'practitioner_id',
        'duty_type',
        'date',
        'start_time',
        'end_time',
        'is_primary',
        'backup_practitioner_ids',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
        'start_time' => 'time',
        'end_time' => 'time',
        'backup_practitioner_ids' => 'array',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function practitioner(): BelongsTo
    {
        return $this->belongsTo(Practitioner::class);
    }

    public function isActiveOn(\DateTime $dateTime): bool
    {
        if ($this->date->format('Y-m-d') !== $dateTime->format('Y-m-d')) {
            return false;
        }

        $start = $dateTime->setTime(
            (int) $this->start_time->format('H'),
            (int) $this->start_time->format('i')
        );

        $end = $dateTime->setTime(
            (int) $this->end_time->format('H'),
            (int) $this->end_time->format('i')
        );

        // Handle overnight shifts
        if ($end <= $start) {
            $end->modify('+1 day');
        }

        return $dateTime >= $start && $dateTime <= $end;
    }
}
