<?php

namespace App\Domain\Scheduling;

use App\Domain\Billing\Deposits\DepositService;
use App\Domain\Billing\DepositsPackagesFeature;
use App\Domain\Billing\Packages\PackageService;
use App\Domain\Events\OutboxEventRecorder;
use App\Domain\Notifications\AppointmentConfirmationService;
use App\Domain\Notifications\StaffRequestNotifier;
use App\Domain\Scheduling\Exceptions\BookingConflictException;
use App\Domain\Scheduling\Exceptions\MissingRequiredResourceException;
use App\Models\Animal;
use App\Models\Appointment;
use App\Models\Owner;
use App\Models\Practitioner;
use App\Models\Service;
use App\Services\SchedulingService;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Zakazivanje termina za PRIJAVLJENOG vlasnika (portal). Vlasnik nema pravo upisa u `appointments`
 * (vlasničke RLS politike su SELECT-only i tako ostaju); upis ide isključivo kroz ovaj servis, u
 * kontekstu ambulante IZ VERIFIKOVANOG reda vlasnika (nikad iz zahtjeva), kroz isti
 * SchedulingService::bookAppointment kao osoblje: provjera resursa, DB exclusion constraint i
 * transakcija (Ustav §5). Klijent bira samo termin koji je sam sistem ponudio: termin se ponovo
 * izračunava iz slobodnih termina i soba se uzima iz njih, ne iz zahtjeva.
 */
class OwnerBookingService
{
    /** Najviše dana u jednom upitu za slobodne termine. */
    public const int MAX_RANGE_DAYS = 14;

    public function __construct(
        private readonly SchedulingService $scheduling,
        private readonly TenantContext $tenants,
        private readonly OutboxEventRecorder $outbox,
        private readonly AuditLogger $audit,
        private readonly StaffRequestNotifier $staffNotifier,
        private readonly AppointmentConfirmationService $confirmations,
        private readonly DepositsPackagesFeature $deposits,
        private readonly PackageService $packages,
        private readonly DepositService $depositService,
    ) {}

    /** @return list<array<string, mixed>> usluge koje se smiju zakazati online (allow-lista polja) */
    public function services(Owner $owner): array
    {
        return $this->inPractice($owner, function () use ($owner) {
            $enabled = $this->deposits->enabledFor($owner->organization_id);

            return $this->bookableServices()->get()
                ->map(fn (Service $s) => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'description' => $s->description,
                    'type' => $s->type,
                    'duration_minutes' => $s->duration_minutes,
                    'booking_mode' => $s->booking_mode,
                    'allowed_species' => $s->allowed_species,
                ] + ($enabled ? $this->prepayment($owner, $s) : []))->values()->all();
        });
    }

    /**
     * E-02: what the owner is told BEFORE confirming (only while the feature is on for the practice): the deposit the
     * service asks for (amount, currency, payment and refund windows, whether a no-show keeps it) or the package session
     * that will be used. Read-only: the numbers come from the service rule and the owner's own packages.
     *
     * @return array{deposit: array<string, mixed>|null, package: array<string, mixed>|null}
     */
    private function prepayment(Owner $owner, Service $service): array
    {
        $usable = $this->packages->usableFor($owner, intval($service->id));
        $package = $usable !== [] && config('deposits.package.auto_redeem', true) === true
            ? ['name' => $usable[0]->name, 'sessions_left' => $usable[0]->sessionsLeft()]
            : null;
        $requirement = $package === null ? $this->depositService->requirementFor($service) : null;

        return [
            'deposit' => $requirement === null ? null : [
                'amount' => $requirement->amount,
                'currency' => $requirement->currency,
                'pay_within_hours' => $requirement->dueHours,
                'free_refund_hours_before' => $requirement->refundHours,
                'kept_on_no_show' => $requirement->forfeitOnNoShow,
            ],
            'package' => $package,
        ];
    }

    /** @return list<array<string, mixed>> */
    public function practitioners(Owner $owner): array
    {
        return $this->inPractice($owner, function () {
            /** @var Collection<int, Practitioner> $vets */
            $vets = Practitioner::query()->where('is_active', true)
                ->whereIn('provider_role', ['vet', 'surgeon', 'specialist'])
                ->orderBy('last_name')->get();

            return $vets->map(fn (Practitioner $p) => [
                'id' => $p->id,
                'name' => $p->getFullName(),
                'title' => $p->title,
                'specialties' => $p->specialties,
            ])->values()->all();
        });
    }

    /**
     * @return array{service: array<string, mixed>, slots: list<array<string, mixed>>}
     *
     * @throws OwnerBookingException
     */
    public function slots(Owner $owner, int $serviceId, string $dateFrom, ?string $dateTo, ?int $practitionerId): array
    {
        return $this->inPractice($owner, function () use ($owner, $serviceId, $dateFrom, $dateTo, $practitionerId) {
            $service = $this->service($serviceId);
            $this->assertPractitioner($practitionerId);
            $slots = $this->rawSlots($owner, $service, $dateFrom, $dateTo ?? $dateFrom, $practitionerId);

            return [
                'service' => ['id' => $service->id, 'name' => $service->name, 'duration_minutes' => $service->duration_minutes],
                // Soba i interni resursi se ne izlažu vlasniku; rezervaciju radi servis.
                'slots' => array_map(fn (array $s) => [
                    'starts_at' => $s['starts_at'],
                    'ends_at' => $s['ends_at'],
                    'practitioner_id' => $s['practitioner_id'],
                    'practitioner_name' => $s['practitioner_name'],
                ], $slots),
            ];
        });
    }

    /**
     * @param  array{animal_id: int, service_id: int, starts_at: string, practitioner_id?: int|null, reason?: string|null}  $data
     *
     * @throws OwnerBookingException
     */
    public function book(Owner $owner, array $data): Appointment
    {
        return $this->inPractice($owner, function () use ($owner, $data) {
            $service = $this->service($data['service_id']);
            $animal = $this->ownedAnimal($owner, $data['animal_id']);

            $species = $animal->species?->code;
            if ($species !== null && ! $service->isAllowedForSpecies($species)) {
                throw new OwnerBookingException(__('mobile.booking.species_not_allowed'));
            }

            $maxActive = (int) config('portal.booking.max_active_per_owner', 5);
            $active = Appointment::query()->where('owner_id', $owner->id)
                ->whereIn('status', ['requested', 'confirmed'])->where('starts_at', '>=', now())->count();
            if ($maxActive > 0 && $active >= $maxActive) {
                throw new OwnerBookingException(__('mobile.booking.too_many_active'), 429);
            }

            $startsAt = Carbon::parse($data['starts_at']);
            $practitionerId = $data['practitioner_id'] ?? null;
            $this->assertPractitioner($practitionerId);

            // Samo termin koji sistem stvarno nudi (raspored, odsustva, minimalni predstojeći rok, konflikti).
            $offered = collect($this->rawSlots($owner, $service, $startsAt->toDateString(), $startsAt->toDateString(), $practitionerId))
                ->first(fn (array $s) => Carbon::parse($s['starts_at'])->equalTo($startsAt));
            if ($offered === null) {
                throw new OwnerBookingException(__('mobile.booking.slot_unavailable'), 409);
            }

            $direct = $service->booking_mode === 'direct';

            // U portal zahtjevu je podrazumijevani čuvar `portal` (Owner), a SchedulingService koristi auth()->id()/user()
            // za `created_by` (FK na users) i za potvrdu osoblja. Za vrijeme upisa podrazumijevani čuvar je `web`
            // (bez korisnika), pa termin nema autora osoblja i ne potvrđuje ga niko osim ovog servisa.
            $previousGuard = Auth::getDefaultDriver();
            Auth::shouldUse('web');

            try {
                $appointment = $this->scheduling->bookAppointment((string) $owner->organization_id, $service, [
                    'animal_id' => $animal->id,
                    'owner_id' => $owner->id,
                    'practitioner_id' => $offered['practitioner_id'],
                    'room_id' => $offered['room_id'],
                    'starts_at' => $offered['starts_at'],
                    'booking_mode' => $direct ? 'direct' : 'indirect',
                    'reason' => isset($data['reason']) ? mb_substr($data['reason'], 0, 1000) : null,
                    'metadata' => ['source' => 'owner_portal'],
                    'created_by' => null,
                ]);
            } catch (BookingConflictException) {
                throw new OwnerBookingException(__('mobile.booking.slot_unavailable'), 409);
            } catch (MissingRequiredResourceException) {
                throw new OwnerBookingException(__('mobile.booking.resource_missing'));
            } finally {
                Auth::shouldUse($previousGuard);
            }

            // Direktna usluga se potvrđuje odmah, ali samo kad je bar jedan resurs stvarno rezervisan (Ustav §5).
            if ($direct && (bool) config('portal.booking.auto_confirm_direct', true) && $appointment->resourceReservations()->where('is_active', true)->exists()) {
                $appointment->forceFill(['status' => 'confirmed', 'confirmed_at' => now()])->save();
                $this->outbox->record((string) $owner->organization_id, 'appointment.confirmed', Appointment::class, $appointment->id, [
                    'starts_at' => $appointment->starts_at->toIso8601String(), 'source' => 'owner_portal',
                ]);
                $this->confirmations->send($appointment);
            }

            $this->audit->record('portal.appointment_booked', $appointment, [
                'owner_id' => $owner->id, 'status' => $appointment->status, 'service_id' => $service->id,
            ], organizationId: $owner->organization_id, entityType: 'appointments', entityId: $appointment->id);

            if ($appointment->status === 'requested') {
                $this->staffNotifier->appointmentRequested($appointment, 'portal');
            }

            return $appointment->load(['service', 'practitioner', 'animal']);
        });
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function inPractice(Owner $owner, callable $callback): mixed
    {
        return $this->tenants->runAs($owner->organization_id, $callback);
    }

    private function bookableServices()
    {
        return Service::query()->where('is_active', true)
            ->where('is_emergency', false)->where('is_surgery', false)->where('is_hospitalization', false)
            ->whereIn('booking_mode', ['direct', 'indirect'])->orderBy('name');
    }

    private function service(int $id): Service
    {
        $service = $this->bookableServices()->whereKey($id)->first();
        if ($service === null) {
            throw new OwnerBookingException(__('mobile.booking.service_unavailable'), 422);
        }

        return $service;
    }

    private function assertPractitioner(?int $practitionerId): void
    {
        if ($practitionerId !== null && ! Practitioner::query()->whereKey($practitionerId)->where('is_active', true)->exists()) {
            throw new OwnerBookingException(__('mobile.booking.practitioner_unavailable'), 422);
        }
    }

    private function ownedAnimal(Owner $owner, int $animalId): Animal
    {
        /** @var Collection<int, Animal> $found */
        $found = Animal::query()->with('species')->whereKey($animalId)
            ->where(fn ($q) => $q->where('owner_id', $owner->id)
                ->orWhereIn('id', fn ($s) => $s->select('animal_id')->from('owner_animal')->where('owner_id', $owner->id)))
            ->get();

        if ($found->isEmpty()) {
            throw new OwnerBookingException(__('mobile.booking.animal_not_found'), 404);
        }

        return $found->first();
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws OwnerBookingException
     */
    private function rawSlots(Owner $owner, Service $service, string $dateFrom, string $dateTo, ?int $practitionerId): array
    {
        $from = Carbon::parse($dateFrom)->startOfDay();
        $to = Carbon::parse($dateTo)->startOfDay();
        if ($to->lt($from) || $from->diffInDays($to) >= self::MAX_RANGE_DAYS || $from->lt(now()->startOfDay())) {
            throw new OwnerBookingException(__('mobile.booking.range_invalid'));
        }

        return $this->scheduling->getAvailableSlots(
            (string) $owner->organization_id,
            $service,
            $from->toDateString(),
            $to->toDateString(),
            $practitionerId !== null ? (string) $practitionerId : null,
        );
    }
}
