<?php

namespace App\Models;

use Carbon\CarbonImmutable;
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
        // start_time/end_time are PostgreSQL `time` columns. Eloquent has no `time` cast (an unknown
        // cast name silently leaves the raw "HH:MM:SS" string), so they stay strings on purpose
        // and are interpreted only through startsAt()/endsAt().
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

    /** Shift start as a moment on the shift date, in the given timezone (default: app timezone). */
    public function startsAt(?string $timezone = null): CarbonImmutable
    {
        return CarbonImmutable::parse($this->date->toDateString().' '.$this->start_time, $timezone ?? (string) config('app.timezone', 'UTC'));
    }

    /** Shift end; a shift that ends at or before its start (overnight, 24h) ends the next day. */
    public function endsAt(?string $timezone = null): CarbonImmutable
    {
        $start = $this->startsAt($timezone);
        $end = CarbonImmutable::parse($this->date->toDateString().' '.$this->end_time, $start->getTimezone());

        return $end <= $start ? $end->addDay() : $end;
    }

    /** Whether the shift (including an overnight one that began on its date) covers the instant. */
    public function isActiveAt(\DateTimeInterface $moment): bool
    {
        $moment = CarbonImmutable::instance($moment);
        $timezone = $moment->getTimezone()->getName();

        return $moment >= $this->startsAt($timezone) && $moment < $this->endsAt($timezone);
    }

    /** @deprecated use isActiveAt() */
    public function isActiveOn(\DateTimeInterface $dateTime): bool
    {
        return $this->isActiveAt($dateTime);
    }
}
