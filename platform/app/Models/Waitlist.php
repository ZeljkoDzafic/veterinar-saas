<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Waitlist extends BaseModel
{
    protected $table = 'waitlist';

    protected $fillable = [
        'organization_id',
        'animal_id',
        'owner_id',
        'service_id',
        'preferred_practitioner_id',
        'preferred_date_from',
        'preferred_date_to',
        'preferred_time_windows',
        'urgency',
        'status',
        'position',
        'notified_at',
        'expires_at',
        'booked_at',
        'booked_appointment_id',
        'notes',
    ];

    protected $casts = [
        'preferred_date_from' => 'date',
        'preferred_date_to' => 'date',
        'preferred_time_windows' => 'array',
        'notified_at' => 'datetime',
        'expires_at' => 'datetime',
        'booked_at' => 'datetime',
    ];

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function preferredPractitioner(): BelongsTo
    {
        return $this->belongsTo(Practitioner::class, 'preferred_practitioner_id');
    }

    public function bookedAppointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'booked_appointment_id');
    }

    public function notify(): void
    {
        $this->update([
            'status' => 'notified',
            'notified_at' => now(),
        ]);
    }

    public function book(Appointment $appointment): void
    {
        $this->update([
            'status' => 'booked',
            'booked_at' => now(),
            'booked_appointment_id' => $appointment->id,
        ]);
    }

    public function cancel(): void
    {
        $this->update(['status' => 'cancelled']);
    }
}
