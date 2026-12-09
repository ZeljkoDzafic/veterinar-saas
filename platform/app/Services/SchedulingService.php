<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Practitioner;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\Service;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class SchedulingService
{
    public function getAvailableSlots(
        string $organizationId,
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
            if ($date->diffInDays(now()) > $maxAdvanceDays) {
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
                    if ($bufferStart->diffInMinutes(now()) < $minAdvanceMinutes) {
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
        return \DB::transaction(function () use ($organizationId, $service, $data) {
            // Verify all required resources are available
            $this->verifyResourcesAvailable($organizationId, $service, $data);

            $appointment = Appointment::create([
                'organization_id' => $organizationId,
                'animal_id' => $data['animal_id'],
                'owner_id' => $data['owner_id'],
                'service_id' => $service->id,
                'practitioner_id' => $data['practitioner_id'] ?? null,
                'room_id' => $data['room_id'] ?? null,
                'status' => $data['booking_mode'] === 'direct' ? 'confirmed' : 'requested',
                'booking_mode' => $data['booking_mode'],
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'duration_minutes' => $service->duration_minutes,
                'buffer_before_minutes' => $service->buffer_before_minutes,
                'buffer_after_minutes' => $service->buffer_after_minutes,
                'reason' => $data['reason'] ?? null,
                'created_by' => $data['created_by'] ?? auth()->id(),
            ]);

            // Reserve resources
            $this->reserveResources($appointment, $service);

            if ($data['booking_mode'] === 'direct') {
                $appointment->confirm(auth()->user());
            }

            return $appointment;
        });
    }

    protected function verifyResourcesAvailable(
        string $organizationId,
        Service $service,
        array $data
    ): void {
        // Check practitioner
        if ($service->requiresPractitionerRole('surgeon')) {
            if (empty($data['practitioner_id'])) {
                throw new \Exception('Kirurg je obavezan za ovu uslugu');
            }
            $practitioner = Practitioner::where('id', $data['practitioner_id'])
                ->where('organization_id', $organizationId)
                ->where('provider_role', 'surgeon')
                ->where('is_active', true)
                ->first();
            if (! $practitioner) {
                throw new \Exception('Odabrani kirurg nije dostupan');
            }
        }

        if ($service->requiresPractitionerRole('anesthesiologist')) {
            if (empty($data['practitioner_id'])) {
                throw new \Exception('Anesteziolog je obavezan za ovu uslugu');
            }
        }

        // Check room
        if ($service->requiresRoom('surgery')) {
            if (empty($data['room_id'])) {
                throw new \Exception('Operacijska sala je obavezna');
            }
            $room = Room::where('id', $data['room_id'])
                ->where('organization_id', $organizationId)
                ->where('type', 'surgery')
                ->where('is_active', true)
                ->first();
            if (! $room) {
                throw new \Exception('Odabrana operacijska sala nije dostupna');
            }
        }

        // Check appointment conflicts
        $conflicts = Appointment::findConflicts(
            $organizationId,
            $data['starts_at'],
            $data['ends_at'],
            $service->buffer_before_minutes,
            $service->buffer_after_minutes,
            $data['practitioner_id'] ?? null,
            $data['room_id'] ?? null
        );

        if ($conflicts->isNotEmpty()) {
            throw new \Exception('Termin nije dostupan - postoji konflikt');
        }
    }

    protected function reserveResources(Appointment $appointment, Service $service): void
    {
        // Resources are reserved via the appointment record itself
        // The exclusion constraint in DB + advisory lock in application prevents double-booking
    }
}
