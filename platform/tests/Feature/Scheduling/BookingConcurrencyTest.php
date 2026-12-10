<?php

namespace Tests\Feature\Scheduling;

use App\Domain\Scheduling\Exceptions\BookingConflictException;
use App\Domain\Scheduling\Exceptions\MissingRequiredResourceException;
use App\Models\Animal;
use App\Models\Appointment;
use App\Models\AppointmentResource;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\Practitioner;
use App\Models\Room;
use App\Models\Service;
use App\Models\Species;
use App\Models\User;
use App\Services\SchedulingService;
use App\Support\Tenancy\TenantContext;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BookingConcurrencyTest extends TestCase
{
    protected Organization $orgA;

    protected Organization $orgB;

    protected Service $surgeryService;

    protected Practitioner $surgeon;

    protected Practitioner $anesthesiologist;

    protected Room $surgeryRoom;

    protected Owner $ownerA;

    protected Animal $animalA;

    protected SchedulingService $scheduling;

    protected function setUp(): void
    {
        parent::setUp();

        $this->scheduling = app(SchedulingService::class);
        $this->actingAs(User::forceCreate([
            'first_name' => 'Test',
            'last_name' => 'Veterinar',
            'email' => 'vet-a@example.test',
            'password' => bcrypt('password'),
            'status' => 'active',
        ]));

        $this->orgA = Organization::forceCreate([
            'name' => 'Ordinacija A',
            'slug' => 'ordinacija-a',
            'status' => 'active',
        ]);
        $this->orgB = Organization::forceCreate([
            'name' => 'Ordinacija B',
            'slug' => 'ordinacija-b',
            'status' => 'active',
        ]);

        $species = Species::create([
            'code' => 'CANINE',
            'category' => 'companion',
            'name' => ['bs' => 'Pas'],
        ]);

        $this->ownerA = Owner::forceCreate([
            'organization_id' => $this->orgA->id,
            'first_name' => 'Ana',
            'last_name' => 'Anić',
            'is_active' => true,
        ]);

        $this->animalA = Animal::forceCreate([
            'organization_id' => $this->orgA->id,
            'owner_id' => $this->ownerA->id,
            'species_id' => $species->id,
            'name' => 'Rex',
            'sex' => 'male',
            'status' => 'active',
        ]);

        $this->surgeon = Practitioner::forceCreate([
            'organization_id' => $this->orgA->id,
            'first_name' => 'Kirurg',
            'last_name' => 'A',
            'provider_role' => 'surgeon',
            'is_active' => true,
        ]);

        $this->anesthesiologist = Practitioner::forceCreate([
            'organization_id' => $this->orgA->id,
            'first_name' => 'Anesteziolog',
            'last_name' => 'A',
            'provider_role' => 'anesthesiologist',
            'is_active' => true,
        ]);

        $this->surgeryRoom = Room::forceCreate([
            'organization_id' => $this->orgA->id,
            'name' => 'Operacijska sala',
            'type' => 'surgery',
            'is_active' => true,
        ]);

        $this->surgeryService = Service::forceCreate([
            'organization_id' => $this->orgA->id,
            'code' => 'SURGERY-001',
            'name' => 'Kirurgija',
            'type' => 'surgery',
            'booking_mode' => 'surgery',
            'duration_minutes' => 60,
            'buffer_before_minutes' => 5,
            'buffer_after_minutes' => 5,
            'required_practitioner_roles' => ['surgeon', 'anesthesiologist'],
            'required_resources' => [['resource_type' => 'room', 'role' => 'surgery']],
            'is_active' => true,
            'is_surgery' => true,
        ]);
    }

    protected function surgeryPayload(Carbon $start, array $overrides = []): array
    {
        return array_merge([
            'animal_id' => $this->animalA->id,
            'owner_id' => $this->ownerA->id,
            'practitioner_id' => $this->surgeon->id,
            'anesthesiologist_id' => $this->anesthesiologist->id,
            'room_id' => $this->surgeryRoom->id,
            'booking_mode' => 'direct',
            'starts_at' => $start,
            'ends_at' => $start->copy()->addMinutes($this->surgeryService->duration_minutes),
            'created_by' => auth()->id(),
        ], $overrides);
    }

    #[Test]
    public function surgeryBookingReservesSurgeonAnesthesiologistAndRoomAtomically(): void
    {
        app(TenantContext::class)->setTenant($this->orgA);
        $start = now()->addDays(7)->setTime(10, 0);

        $appointment = $this->scheduling->bookAppointment(
            (string) $this->orgA->id,
            $this->surgeryService,
            $this->surgeryPayload($start)
        );

        $this->assertSame('confirmed', $appointment->status);
        $this->assertSame($this->anesthesiologist->id, $appointment->metadata['anesthesiologist_id']);

        $types = $appointment->resourceReservations()->pluck('resource_type')->sort()->values();
        $this->assertSame(['anesthesiologist', 'practitioner', 'room'], $types->all());
    }

    #[Test]
    public function overlappingBookingForSameSurgeonIsRejectedAndLeavesNoPartialRows(): void
    {
        app(TenantContext::class)->setTenant($this->orgA);
        $start = now()->addDays(7)->setTime(10, 0);

        $this->scheduling->bookAppointment(
            (string) $this->orgA->id,
            $this->surgeryService,
            $this->surgeryPayload($start)
        );

        try {
            $this->scheduling->bookAppointment(
                (string) $this->orgA->id,
                $this->surgeryService,
                $this->surgeryPayload($start->copy()->addMinutes(30))
            );
            $this->fail('Očekivan BookingConflictException za preklapajući termin.');
        } catch (BookingConflictException) {
            $this->assertDatabaseCount('appointments', 1);
            $this->assertDatabaseCount('appointment_resources', 3);
        }
    }

    #[Test]
    public function databaseExclusionConstraintRejectsOverlappingResourceReservation(): void
    {
        app(TenantContext::class)->setTenant($this->orgA);
        $start = now()->addDays(7)->setTime(10, 0);

        $first = $this->scheduling->bookAppointment(
            (string) $this->orgA->id,
            $this->surgeryService,
            $this->surgeryPayload($start)
        );

        // Drugi termin upisan direktno (mimioid servisnog puta) — DB mora odbiti rezervaciju istog kirurga.
        $second = Appointment::forceCreate([
            'organization_id' => $this->orgA->id,
            'animal_id' => $this->animalA->id,
            'owner_id' => $this->ownerA->id,
            'service_id' => $this->surgeryService->id,
            'practitioner_id' => $this->surgeon->id,
            'status' => 'requested',
            'booking_mode' => 'direct',
            'starts_at' => $start->copy()->addMinutes(30),
            'ends_at' => $start->copy()->addMinutes(90),
            'duration_minutes' => 60,
            'buffer_before_minutes' => 5,
            'buffer_after_minutes' => 5,
        ]);

        $this->expectException(QueryException::class);

        AppointmentResource::create([
            'organization_id' => $this->orgA->id,
            'appointment_id' => $second->id,
            'resource_type' => 'practitioner',
            'resource_id' => $this->surgeon->id,
            'starts_at' => $start->copy()->addMinutes(25),
            'ends_at' => $start->copy()->addMinutes(95),
            'is_active' => true,
        ]);

        $this->assertNotNull($first); // unreachable kad constraint proradi kako treba
    }

    #[Test]
    public function missingAnesthesiologistAbortsWithoutPersistingAppointment(): void
    {
        app(TenantContext::class)->setTenant($this->orgA);
        $start = now()->addDays(7)->setTime(10, 0);

        $this->expectException(MissingRequiredResourceException::class);

        try {
            $this->scheduling->bookAppointment(
                (string) $this->orgA->id,
                $this->surgeryService,
                $this->surgeryPayload($start, ['anesthesiologist_id' => null])
            );
        } finally {
            $this->assertDatabaseCount('appointments', 0);
            $this->assertDatabaseCount('appointment_resources', 0);
        }
    }

    #[Test]
    public function rescheduleMovesReservationsAndKeepsSingleAppointment(): void
    {
        app(TenantContext::class)->setTenant($this->orgA);
        $start = now()->addDays(7)->setTime(10, 0);

        $appointment = $this->scheduling->bookAppointment(
            (string) $this->orgA->id,
            $this->surgeryService,
            $this->surgeryPayload($start)
        );

        $newStart = $start->copy()->addDay();
        $rescheduled = $this->scheduling->rescheduleAppointment($appointment, [
            'starts_at' => $newStart,
            'ends_at' => $newStart->copy()->addMinutes(60),
        ]);

        $this->assertSame($appointment->id, $rescheduled->id);
        $this->assertSame($newStart->format('Y-m-d H:i'), $rescheduled->starts_at->format('Y-m-d H:i'));
        $this->assertDatabaseCount('appointments', 1);
        $this->assertSame(3, $rescheduled->resourceReservations()->where('is_active', false)->count());
        $this->assertSame(3, $rescheduled->resourceReservations()->where('is_active', true)->count());

        // Oslobođeni stari slot se može ponovo zauzeti.
        $rebooked = $this->scheduling->bookAppointment(
            (string) $this->orgA->id,
            $this->surgeryService,
            $this->surgeryPayload($start)
        );
        $this->assertNotSame($appointment->id, $rebooked->id);
    }

    #[Test]
    public function rescheduleIntoConflictLeavesOriginalUnchanged(): void
    {
        app(TenantContext::class)->setTenant($this->orgA);
        $start = now()->addDays(7)->setTime(10, 0);

        $first = $this->scheduling->bookAppointment(
            (string) $this->orgA->id,
            $this->surgeryService,
            $this->surgeryPayload($start)
        );

        $secondStart = $start->copy()->addDay();
        $this->scheduling->bookAppointment(
            (string) $this->orgA->id,
            $this->surgeryService,
            $this->surgeryPayload($secondStart)
        );

        try {
            $this->scheduling->rescheduleAppointment($first, [
                'starts_at' => $secondStart,
                'ends_at' => $secondStart->copy()->addMinutes(60),
            ]);
            $this->fail('Očekivan BookingConflictException pri pomjeranju u zauzet slot.');
        } catch (BookingConflictException) {
            $fresh = $first->fresh();
            $this->assertSame($start->format('Y-m-d H:i'), $fresh->starts_at->format('Y-m-d H:i'));
            $this->assertSame(3, $fresh->resourceReservations()->where('is_active', true)->count());
            $this->assertSame(0, $fresh->resourceReservations()->where('is_active', false)->count());
        }
    }

    #[Test]
    public function tenantBCannotReadOrBookWithTenantAResources(): void
    {
        app(TenantContext::class)->setTenant($this->orgA);
        $start = now()->addDays(7)->setTime(10, 0);

        $appointment = $this->scheduling->bookAppointment(
            (string) $this->orgA->id,
            $this->surgeryService,
            $this->surgeryPayload($start)
        );

        // Tenant B kontekst: A termin i njegove rezervacije nisu vidljivi.
        app(TenantContext::class)->setTenant($this->orgB);

        $this->assertNull(Appointment::query()->find($appointment->id));
        $this->assertSame(0, AppointmentResource::query()->count());

        // Booking u B sa A kirurgom mora biti odbijen (resurs pripada drugoj ordinaciji).
        $this->expectException(MissingRequiredResourceException::class);

        $this->scheduling->bookAppointment(
            (string) $this->orgB->id,
            $this->surgeryService,
            $this->surgeryPayload($start->copy()->addDays(1))
        );
    }
}
