<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends BaseModel
{
    use SoftDeletes;

    protected $table = 'rooms';

    protected $fillable = [
        'organization_id',
        'name',
        'type',
        'capacity',
        'equipment',
        'is_active',
        'requires_sterilization',
        'sterilization_duration_minutes',
        'settings',
    ];

    protected $casts = [
        'equipment' => 'array',
        'settings' => 'array',
    ];

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function absences(): HasMany
    {
        return $this->hasMany(Absence::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function encounters(): HasMany
    {
        return $this->hasMany(Encounter::class);
    }

    public function isAvailableAt(\DateTime $dateTime, int $durationMinutes = 0): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $endTime = clone $dateTime;
        $endTime->modify("+{$durationMinutes} minutes");

        // Check absences
        $isAbsent = $this->absences()
            ->where('start_date', '<=', $dateTime)
            ->where('end_date', '>=', $dateTime)
            ->where(function ($q) use ($dateTime) {
                $q->whereNull('start_time')
                    ->orWhere('start_time', '<=', $dateTime->format('H:i:s'));
            })
            ->where(function ($q) use ($endTime) {
                $q->whereNull('end_time')
                    ->orWhere('end_time', '>=', $endTime->format('H:i:s'));
            })
            ->exists();

        if ($isAbsent) {
            return false;
        }

        // Check schedule
        $dayOfWeek = (int) $dateTime->format('w');

        return $this->schedules()
            ->where('day_of_week', $dayOfWeek)
            ->where('is_active', true)
            ->where('start_time', '<=', $dateTime->format('H:i:s'))
            ->where('end_time', '>=', $endTime->format('H:i:s'))
            ->where(function ($q) use ($dateTime) {
                $q->whereNull('effective_from')
                    ->orWhere('effective_from', '<=', $dateTime);
            })
            ->where(function ($q) use ($dateTime) {
                $q->whereNull('effective_until')
                    ->orWhere('effective_until', '>=', $dateTime);
            })
            ->exists();
    }
}
