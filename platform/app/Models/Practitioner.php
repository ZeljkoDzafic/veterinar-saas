<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Practitioner extends BaseModel
{
    use SoftDeletes;

    protected $table = 'practitioners';

    protected $fillable = [
        'organization_id',
        'user_id',
        'first_name',
        'last_name',
        'title',
        'license_number',
        'license_status',
        'license_jurisdiction',
        'specialties',
        'languages',
        'provider_role',
        'phone',
        'email',
        'avatar',
        'settings',
        'is_active',
        'accepts_emergency',
        'hired_at',
        'left_at',
    ];

    protected $casts = [
        'specialties' => 'array',
        'languages' => 'array',
        'settings' => 'array',
        'hired_at' => 'date',
        'left_at' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function absences(): HasMany
    {
        return $this->hasMany(Absence::class);
    }

    public function dutyShifts(): HasMany
    {
        return $this->hasMany(EmergencyDutyShift::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function encounters(): HasMany
    {
        return $this->hasMany(Encounter::class);
    }

    public function getFullName(): string
    {
        $title = $this->title !== null && $this->title !== '' ? "{$this->title} " : '';

        return "{$title}{$this->first_name} {$this->last_name}";
    }

    public function isAvailableAt(\DateTime $dateTime): bool
    {
        if (! $this->is_active) {
            return false;
        }

        // Check absences
        $isAbsent = $this->absences()
            ->where('start_date', '<=', $dateTime)
            ->where('end_date', '>=', $dateTime)
            ->where(function ($q) use ($dateTime) {
                $q->whereNull('start_time')
                    ->orWhere('start_time', '<=', $dateTime->format('H:i:s'));
            })
            ->where(function ($q) use ($dateTime) {
                $q->whereNull('end_time')
                    ->orWhere('end_time', '>=', $dateTime->format('H:i:s'));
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
