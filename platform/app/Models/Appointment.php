<?php

namespace App\Models;

use App\Domain\Events\OutboxEventRecorder;
use App\Domain\Notifications\AppointmentConfirmationService;
use App\Domain\Scheduling\AppointmentStatuses;
use App\Domain\Scheduling\WaitlistService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Appointment extends BaseModel
{
    use SoftDeletes;

    protected $table = 'appointments';

    protected $fillable = [
        'organization_id',
        'animal_id',
        'owner_id',
        'service_id',
        'practitioner_id',
        'room_id',
        'status',
        'booking_mode',
        'starts_at',
        'ends_at',
        'duration_minutes',
        'buffer_before_minutes',
        'buffer_after_minutes',
        'reason',
        'triage',
        'created_by',
        'confirmed_by',
        'confirmed_at',
        'checked_in_at',
        'cancelled_at',
        'cancellation_reason',
        'is_recurring',
        'recurrence_rule_id',
        'metadata',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'checked_in_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'triage' => 'array',
        'metadata' => 'array',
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

    public function practitioner(): BelongsTo
    {
        return $this->belongsTo(Practitioner::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function recurrenceRule(): BelongsTo
    {
        return $this->belongsTo(RecurrenceRule::class);
    }

    public function waitlistEntries(): HasMany
    {
        return $this->hasMany(Waitlist::class, 'booked_appointment_id');
    }

    public function resourceReservations(): HasMany
    {
        return $this->hasMany(AppointmentResource::class);
    }

    public function encounter(): HasOne
    {
        return $this->hasOne(Encounter::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'requested';
    }

    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }

    public function isCheckedIn(): bool
    {
        return $this->status === 'checked_in';
    }

    public function isInProgress(): bool
    {
        return $this->status === 'in_progress';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isCancelled(): bool
    {
        return in_array($this->status, AppointmentStatuses::FREEING, true);
    }

    public function isSlotExceeded(): bool
    {
        return $this->status === AppointmentStatuses::SLOT_EXCEEDED;
    }

    public function canBeConfirmed(): bool
    {
        return $this->status === 'requested';
    }

    public function canBeCheckedIn(): bool
    {
        return $this->status === 'confirmed';
    }

    public function canBeCancelled(): bool
    {
        return ! in_array($this->status, AppointmentStatuses::TERMINAL, true);
    }

    public function confirm(User $user): void
    {
        $this->update([
            'status' => 'confirmed',
            'confirmed_by' => $user->id,
            'confirmed_at' => now(),
        ]);

        // C-14: confirmation over the channel cascade; a failure never undoes the confirmation.
        app(AppointmentConfirmationService::class)->send($this);
    }

    public function checkIn(): void
    {
        $this->update([
            'status' => 'checked_in',
            'checked_in_at' => now(),
        ]);
    }

    public function cancel(User $user, string $reason): void
    {
        $this->cancelAs(AppointmentStatuses::CANCELLED, $user, $reason);
    }

    /** Opravdano otkazano: klijent je otkazao uz opravdan razlog. */
    public function cancelJustified(User $user, string $reason): void
    {
        $this->cancelAs(AppointmentStatuses::CANCELLED_JUSTIFIED, $user, $reason);
    }

    /** Otkazano od strane veterinara. */
    public function cancelByVet(User $user, string $reason): void
    {
        $this->cancelAs(AppointmentStatuses::CANCELLED_BY_VET, $user, $reason);
    }

    /**
     * Probijen termin: vrijeme termina je isteklo, a pregled nije zavrsen. Poziva ga automatska
     * komanda; ne mijenja nista osim statusa (pregled se moze zavrsiti iz ovog statusa).
     */
    public function markSlotExceeded(): void
    {
        $this->guardTransition(AppointmentStatuses::SLOT_EXCEEDED);
        $this->update(['status' => AppointmentStatuses::SLOT_EXCEEDED]);

        app(OutboxEventRecorder::class)->record(
            $this->organization_id !== null ? (string) $this->organization_id : null,
            'appointment.affected',
            self::class,
            $this->id,
            ['action' => AppointmentStatuses::SLOT_EXCEEDED]
        );
    }

    public function canTransitionTo(string $status): bool
    {
        return AppointmentStatuses::canTransition((string) $this->status, $status);
    }

    private function cancelAs(string $status, User $user, string $reason): void
    {
        $this->guardTransition($status);

        $this->update([
            'status' => $status,
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ]);

        // Oslobodi rezervacije resursa (exclusion constraint poštuje samo aktivne redove).
        $this->resourceReservations()->update(['is_active' => false]);

        app(OutboxEventRecorder::class)->record(
            $this->organization_id !== null ? (string) $this->organization_id : null,
            'appointment.affected',
            self::class,
            $this->id,
            ['action' => $status, 'by' => $user->id]
        );

        try {
            app(WaitlistService::class)->offerFreed($this);
        } catch (\Throwable $e) {
            report($e); // never fail a cancellation because of the waiting list
        }
    }

    private function guardTransition(string $to): void
    {
        // Historijski tok: status 'cancelled' se smio postaviti iz bilo kog ne-zavrsenog statusa.
        if ($to === AppointmentStatuses::CANCELLED && $this->canBeCancelled()) {
            return;
        }

        if (! $this->canTransitionTo($to)) {
            throw new \DomainException("Termin u statusu '{$this->status}' se ne može prebaciti u '{$to}'.");
        }
    }

    public function getBufferStart(): \DateTime
    {
        $start = clone $this->starts_at;

        return $start->modify("-{$this->buffer_before_minutes} minutes");
    }

    public function getBufferEnd(): \DateTime
    {
        $end = clone $this->ends_at;

        return $end->modify("+{$this->buffer_after_minutes} minutes");
    }

    public function conflictsWith(Appointment $other): bool
    {
        if ($this->id === $other->id) {
            return false;
        }

        $thisStart = $this->getBufferStart();
        $thisEnd = $this->getBufferEnd();
        $otherStart = $other->getBufferStart();
        $otherEnd = $other->getBufferEnd();

        return $thisStart < $otherEnd && $otherStart < $thisEnd;
    }

    public static function findConflicts(
        int|string $organizationId,
        \DateTime $startsAt,
        \DateTime $endsAt,
        int $bufferBefore = 5,
        int $bufferAfter = 5,
        int|string|null $practitionerId = null,
        int|string|null $roomId = null,
        int|string|null $excludeId = null
    ): Collection {
        $query = self::where('organization_id', $organizationId)
            ->whereNotIn('status', AppointmentStatuses::FREEING)
            ->where(function ($q) use ($startsAt, $endsAt, $bufferBefore, $bufferAfter) {
                $bufferStart = (clone $startsAt)->modify("-{$bufferBefore} minutes");
                $bufferEnd = (clone $endsAt)->modify("+{$bufferAfter} minutes");

                $q->where('starts_at', '<', $bufferEnd)
                    ->where('ends_at', '>', $bufferStart);
            });

        if ($practitionerId) {
            $query->where('practitioner_id', $practitionerId);
        }

        if ($roomId) {
            $query->where('room_id', $roomId);
        }

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->get();
    }
}
