<?php

namespace App\Services;

use App\Domain\Events\OutboxEventRecorder;
use App\Domain\Scheduling\AppointmentStatuses;
use App\Domain\Scheduling\Exceptions\BookingConflictException;
use App\Domain\Scheduling\Exceptions\MissingRequiredResourceException;
use App\Models\Appointment;
use App\Models\AppointmentResource;
use App\Models\Practitioner;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\Service;
use App\Support\Audit\AuditLogger;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class SchedulingService
{
    public function __construct(private OutboxEventRecorder $outbox) {}

    public function getAvailableSlots(
        int|string $organizationId,
        Service $service,
        string $dateFrom,
        string $dateTo,
        ?string $practitionerId = null
    ): array {
        $slots = [];
        $period = CarbonPeriod::create($dateFrom, $dateTo);
        $slotInterval = config('scheduling.slot_interval_minutes', 15);
        $maxAdvanceDays = config('scheduling.max_advance_booking_days', 90);
        $minAdvanceMinutes = config('scheduling.min_advance_booking_minutes', 30);

        foreach ($period as $date) {
            // Check max advance booking
            if ((int) abs($date->diffInDays(now())) > $maxAdvanceDays) {
                continue;
            }

            // Get schedules for this day
            $dayOfWeek = $date->dayOfWeek;
            $schedules = Schedule::where('organization_id', $organizationId)
                ->where('day_of_week', $dayOfWeek)
                ->where('is_active', true)
                ->where(function ($q) use ($date) {
                    $q->whereNull('effective_from')->orWhere('effective_from', '<=', $date);
                })
                ->where(function ($q) use ($date) {
                    $q->whereNull('effective_until')->orWhere('effective_until', '>=', $date);
                })
                ->whereNotIn('id', function ($q) use ($date) {
                    $q->select('id')->from('schedules')
                        ->whereJsonContains('exceptions', $date->format('Y-m-d'));
                });

            if ($practitionerId) {
                $schedules->where('practitioner_id', $practitionerId);
            } else {
                $schedules->whereHas('practitioner', fn ($q) => $q->where('is_active', true));
            }

            $schedules = $schedules->get();

            foreach ($schedules as $schedule) {
                // Check practitioner availability
                if ($schedule->practitioner_id) {
                    $practitioner = Practitioner::find($schedule->practitioner_id);
                    if (! $practitioner || ! $practitioner->isAvailableAt($date)) {
                        continue;
                    }
                }

                // Check room availability
                if ($schedule->room_id) {
                    $room = Room::find($schedule->room_id);
                    if (! $room || ! $room->isAvailableAt($date, $service->duration_minutes + $service->buffer_before_minutes + $service->buffer_after_minutes)) {
                        continue;
                    }
                }

                // Generate time slots
                $start = Carbon::parse($date->format('Y-m-d').' '.$schedule->start_time);
                $end = Carbon::parse($date->format('Y-m-d').' '.$schedule->end_time);

                while ($start->copy()->addMinutes($service->duration_minutes + $service->buffer_before_minutes + $service->buffer_after_minutes) <= $end) {
                    $slotStart = $start->copy();
                    $slotEnd = $start->copy()->addMinutes($service->duration_minutes);
                    $bufferStart = $slotStart->copy()->subMinutes($service->buffer_before_minutes);
                    $bufferEnd = $slotEnd->copy()->addMinutes($service->buffer_after_minutes);

                    // Check min advance booking
                    if ((int) abs($bufferStart->diffInMinutes(now())) < $minAdvanceMinutes) {
                        $start->addMinutes($slotInterval);
                        continue;
                    }

                    // Check conflicts
                    $conflicts = Appointment::findConflicts(
                        $organizationId,
                        $bufferStart,
                        $bufferEnd,
                        $service->buffer_before_minutes,
                        $service->buffer_after_minutes,
                        $schedule->practitioner_id,
                        $schedule->room_id
                    );

                    if ($conflicts->isEmpty()) {
                        $slots[] = [
                            'starts_at' => $slotStart->toIso8601String(),
                            'ends_at' => $slotEnd->toIso8601String(),
                            'practitioner_id' => $schedule->practitioner_id,
                            'practitioner_name' => $schedule->practitioner?->getFullName(),
                            'room_id' => $schedule->room_id,
                            'room_name' => $schedule->room?->name,
                        ];
                    }

                    $start->addMinutes($slotInterval);
                }
            }
        }

        return $slots;
    }

    public function bookAppointment(
        string $organizationId,
        Service $service,
        array $data
    ): Appointment {
        // VS-003: potvrda termina je jedna transakcija — termin i sve rezervacije
        // resursa nastaju zajedno ili nijedan dio ne ostaje (ustav §5).
        return DB::transaction(function () use ($organizationId, $service, $data) {
            $startsAt = Carbon::parse($data['starts_at']);
            $endsAt = Carbon::parse($data['ends_at'] ?? $startsAt->copy()->addMinutes($service->duration_minutes));

            if ($endsAt->lte($startsAt)) {
                throw new \InvalidArgumentException('Kraj termina mora biti nakon početka.');
            }

            $data['starts_at'] = $startsAt;
            $data['ends_at'] = $endsAt;

            $this->verifyResourcesAvailable($organizationId, $service, $data);

            $metadata = $data['metadata'] ?? [];
            if (! empty($data['anesthesiologist_id'])) {
                $metadata['anesthesiologist_id'] = (int) $data['anesthesiologist_id'];
            }

            try {
                $appointment = Appointment::create([
                    'organization_id' => $organizationId,
                    'animal_id' => $data['animal_id'],
                    'owner_id' => $data['owner_id'],
                    'service_id' => $service->id,
                    'practitioner_id' => $data['practitioner_id'] ?? null,
                    'room_id' => $data['room_id'] ?? null,
                    'status' => 'requested',
                    'booking_mode' => $data['booking_mode'],
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'duration_minutes' => $service->duration_minutes,
                    'buffer_before_minutes' => $service->buffer_before_minutes,
                    'buffer_after_minutes' => $service->buffer_after_minutes,
                    'reason' => $data['reason'] ?? null,
                    'triage' => $data['triage'] ?? null,
                    'metadata' => $metadata,
                    'created_by' => $data['created_by'] ?? auth()->id(),
                ]);

                $this->reserveResources($appointment, $service, $data);
            } catch (QueryException $e) {
                // 23P01 = exclusion_violation: DB constraint je odbio preklapajuću rezervaciju.
                if ($e->getCode() === '23P01' || str_contains($e->getMessage(), 'appointment_resources_no_overlap')) {
                    throw new BookingConflictException('Termin nije dostupan — odabrani resurs je već rezervisan u tom periodu.', 0, $e);
                }

                throw $e;
            }

            // Ustav §5: termin se potvrđuje tek kad su svi obavezni resursi rezervisani.
            // Rezervacije su već upisane u ovoj transakciji; direct booking potvrđuje odmah.
            $confirmed = false;
            if ($data['booking_mode'] === 'direct' && auth()->user() !== null) {
                $appointment->confirm(auth()->user());
                $confirmed = true;
            }

            $this->outbox->record(
                $organizationId,
                $confirmed ? 'appointment.confirmed' : 'appointment.requested',
                Appointment::class,
                $appointment->id,
                [
                    'starts_at' => $startsAt->toIso8601String(),
                    'practitioner_id' => $data['practitioner_id'] ?? null,
                    'room_id' => $data['room_id'] ?? null,
                    'booking_mode' => $data['booking_mode'],
                ]
            );

            return $appointment;
        });
    }

    /**
     * VS-003 nastavak: pomjeranje termina ide istim transakcionim putem kao booking —
     * stare rezervacije se oslobađaju tek kad nove prođu provjeru, a konflikt
     * (app-level ili DB exclusion constraint) ostavlja originalni termin netaknut.
     */
    public function rescheduleAppointment(Appointment $appointment, array $data): Appointment
    {
        return DB::transaction(function () use ($appointment, $data) {
            $locked = Appointment::whereKey($appointment->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->status, [...AppointmentStatuses::TERMINAL, 'in_progress', 'checked_in', AppointmentStatuses::SLOT_EXCEEDED], true)) {
                throw new \RuntimeException("Termin u statusu '{$locked->status}' se ne može pomjeriti.");
            }

            $service = $locked->service;

            $merged = [
                'starts_at' => isset($data['starts_at']) ? Carbon::parse($data['starts_at']) : $locked->starts_at,
                'ends_at' => isset($data['ends_at'])
                    ? Carbon::parse($data['ends_at'])
                    : (isset($data['starts_at']) ? Carbon::parse($data['starts_at'])->addMinutes($locked->duration_minutes) : $locked->ends_at),
                'practitioner_id' => $data['practitioner_id'] ?? $locked->practitioner_id,
                'room_id' => $data['room_id'] ?? $locked->room_id,
                'anesthesiologist_id' => $data['anesthesiologist_id'] ?? $locked->metadata['anesthesiologist_id'] ?? null,
            ];

            if ($merged['ends_at']->lte($merged['starts_at'])) {
                throw new \InvalidArgumentException('Kraj termina mora biti nakon početka.');
            }

            $this->verifyResourcesAvailable((string) $locked->organization_id, $service, $merged, $locked->id);

            $metadata = $locked->metadata ?? [];
            if (! empty($merged['anesthesiologist_id'])) {
                $metadata['anesthesiologist_id'] = (int) $merged['anesthesiologist_id'];
            } else {
                unset($metadata['anesthesiologist_id']);
            }

            try {
                $locked->update([
                    'starts_at' => $merged['starts_at'],
                    'ends_at' => $merged['ends_at'],
                    'practitioner_id' => $merged['practitioner_id'],
                    'room_id' => $merged['room_id'],
                    'metadata' => $metadata,
                ]);

                $locked->resourceReservations()->update(['is_active' => false]);
                $this->reserveResources($locked, $service, $merged);
            } catch (QueryException $e) {
                if ($e->getCode() === '23P01' || str_contains($e->getMessage(), 'appointment_resources_no_overlap')) {
                    throw new BookingConflictException('Termin nije dostupan — odabrani resurs je već rezervisan u tom periodu.', 0, $e);
                }

                throw $e;
            }

            $this->outbox->record(
                (string) $locked->organization_id,
                'appointment.affected',
                Appointment::class,
                $locked->id,
                ['action' => 'rescheduled', 'starts_at' => $merged['starts_at']->toIso8601String()]
            );

            return $locked->fresh();
        });
    }

    /**
     * TB-11: prebacivanje termina na drugog veterinara. Ide istim transakcionim putem kao pomjeranje
     * (provjera pružaoca, konflikta i rezervacija; konflikt ostavlja termin netaknut), pa se
     * vrijeme i prostorija ne mijenjaju. Upis u audit nosi samo ID-eve, bez teksta.
     */
    public function reassignPractitioner(Appointment $appointment, int|string $practitionerId, ?int $byUserId = null): Appointment
    {
        $previous = $appointment->practitioner_id;
        if ($previous !== null && intval($previous) === intval($practitionerId)) {
            return $appointment;
        }

        $updated = $this->rescheduleAppointment($appointment, ['practitioner_id' => (int) $practitionerId]);

        app(AuditLogger::class)->record(
            'appointment.practitioner_reassigned',
            $updated,
            ['from_practitioner_id' => $previous, 'to_practitioner_id' => (int) $practitionerId],
            userId: $byUserId,
        );

        return $updated;
    }

    protected function verifyResourcesAvailable(
        string $organizationId,
        Service $service,
        array $data,
        ?int $excludeAppointmentId = null
    ): void {
        // Glavni pružaoc (za kirurgiju: kirurg) — zasebno polje od anesteziologa.
        if ($service->requiresPractitionerRole('surgeon')) {
            if (empty($data['practitioner_id'])) {
                throw new MissingRequiredResourceException('Kirurg je obavezan za ovu uslugu.');
            }
            $this->verifyPractitioner($organizationId, $data['practitioner_id'], 'surgeon', 'kirurg');
        } elseif (! empty($data['practitioner_id'])) {
            $this->verifyPractitioner($organizationId, $data['practitioner_id'], null, 'pružaoc');
        }

        // Anesteziolog je zaseban resurs od kirurga (VS-003 multi-resource booking).
        if ($service->requiresPractitionerRole('anesthesiologist')) {
            if (empty($data['anesthesiologist_id'])) {
                throw new MissingRequiredResourceException('Anesteziolog je obavezan za ovu uslugu.');
            }
            $this->verifyPractitioner($organizationId, $data['anesthesiologist_id'], 'anesthesiologist', 'anesteziolog');
        } elseif (! empty($data['anesthesiologist_id'])) {
            $this->verifyPractitioner($organizationId, $data['anesthesiologist_id'], 'anesthesiologist', 'anesteziolog');
        }

        if (! empty($data['practitioner_id']) && ! empty($data['anesthesiologist_id'])
            && (int) $data['practitioner_id'] === (int) $data['anesthesiologist_id']) {
            throw new MissingRequiredResourceException('Anesteziolog mora biti druga osoba od kirurga.');
        }

        // Prostorija
        if ($service->requiresRoom('surgery')) {
            if (empty($data['room_id'])) {
                throw new MissingRequiredResourceException('Operacijska sala je obavezna.');
            }
            $room = Room::where('id', $data['room_id'])
                ->where('organization_id', $organizationId)
                ->where('type', 'surgery')
                ->where('is_active', true)
                ->first();
            if (! $room) {
                throw new MissingRequiredResourceException('Odabrana operacijska sala nije dostupna.');
            }
        } elseif (! empty($data['room_id'])) {
            $room = Room::where('id', $data['room_id'])
                ->where('organization_id', $organizationId)
                ->where('is_active', true)
                ->first();
            if (! $room) {
                throw new MissingRequiredResourceException('Odabrana prostorija nije dostupna.');
            }
        }

        // Konflikt na terminima (app-level provjera prije upisa; DB exclusion constraint
        // u appointment_resources je konačna garancija protiv konkurentnog dvostrukog bookinga).
        $conflicts = Appointment::findConflicts(
            $organizationId,
            $data['starts_at'],
            $data['ends_at'],
            $service->buffer_before_minutes,
            $service->buffer_after_minutes,
            $data['practitioner_id'] ?? null,
            $data['room_id'] ?? null,
            $excludeAppointmentId
        );

        if ($conflicts->isNotEmpty()) {
            throw new BookingConflictException('Termin nije dostupan — postoji konflikt.');
        }
    }

    protected function verifyPractitioner(string $organizationId, mixed $practitionerId, ?string $requiredRole, string $label): void
    {
        $query = Practitioner::where('id', $practitionerId)
            ->where('organization_id', $organizationId)
            ->where('is_active', true);

        if ($requiredRole) {
            $query->where('provider_role', $requiredRole);
        }

        if (! $query->exists()) {
            throw new MissingRequiredResourceException("Odabrani {$label} nije dostupan.");
        }
    }

    protected function reserveResources(Appointment $appointment, Service $service, array $data): void
    {
        $rangeStart = Carbon::parse($data['starts_at'])->subMinutes($service->buffer_before_minutes);
        $rangeEnd = Carbon::parse($data['ends_at'])->addMinutes($service->buffer_after_minutes);

        $reservations = [];

        if (! empty($data['practitioner_id'])) {
            $reservations[] = ['practitioner', (int) $data['practitioner_id']];
        }
        if (! empty($data['anesthesiologist_id'])) {
            $reservations[] = ['anesthesiologist', (int) $data['anesthesiologist_id']];
        }
        if (! empty($data['room_id'])) {
            $reservations[] = ['room', (int) $data['room_id']];
        }

        foreach ($reservations as [$type, $resourceId]) {
            AppointmentResource::create([
                'organization_id' => $appointment->organization_id,
                'appointment_id' => $appointment->id,
                'resource_type' => $type,
                'resource_id' => $resourceId,
                'starts_at' => $rangeStart,
                'ends_at' => $rangeEnd,
                'is_active' => true,
            ]);
        }
    }
}
