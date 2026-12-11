<?php

namespace Tests\Feature\Scheduling;

use App\Domain\Scheduling\AppointmentStatuses;
use App\Domain\Scheduling\AppointmentStatusStatistics;
use App\Models\Appointment;
use App\Models\AppointmentResource;
use App\Models\Organization;
use App\Models\Practitioner;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\TenderFixtures;
use Tests\TestCase;

class AppointmentStatusesTest extends TestCase
{
    use TenderFixtures;

    private Organization $org;

    private $owner;

    private $animal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = $this->makeOrg('Ambulanta');
        $this->owner = $this->makeOwner($this->org, 'v@example.test');
        $this->animal = $this->makeAnimal($this->org, $this->owner);
        $this->actingAs($this->memberOf($this->org, 'org_admin'));
        app(TenantContext::class)->setTenant($this->org);
    }

    private function appointment(string $status, ?\DateTimeInterface $at = null): Appointment
    {
        return $this->makeAppointment($this->org, $this->owner, $this->animal, $status, $at ?? now()->addDay());
    }

    #[Test]
    public function theDatabaseAcceptsTheThreeNewStatusesAndNothingElse(): void
    {
        foreach (['slot_exceeded', 'cancelled_justified', 'cancelled_by_vet'] as $status) {
            $this->assertSame($status, $this->appointment($status)->fresh()->status);
        }

        $this->expectException(QueryException::class);
        DB::transaction(fn () => $this->appointment('lost'));
    }

    #[Test]
    public function transitionsFollowTheMap(): void
    {
        $this->assertTrue(AppointmentStatuses::canTransition('confirmed', 'cancelled_by_vet'));
        $this->assertTrue(AppointmentStatuses::canTransition('in_progress', 'slot_exceeded'));
        $this->assertTrue(AppointmentStatuses::canTransition('slot_exceeded', 'completed'));
        $this->assertFalse(AppointmentStatuses::canTransition('completed', 'cancelled_by_vet'));
        $this->assertFalse(AppointmentStatuses::canTransition('cancelled_justified', 'confirmed'));
        $this->assertFalse(AppointmentStatuses::canTransition('requested', 'slot_exceeded'));
        $this->assertSame([], AppointmentStatuses::allowedFrom('no_show'));
    }

    #[Test]
    public function cancelKindsSetTheStatusReasonAndReleaseResources(): void
    {
        $user = auth()->user();
        $vetAppt = $this->appointment('confirmed');
        $justified = $this->appointment('requested', now()->addDays(2));

        $practitioner = Practitioner::forceCreate(['organization_id' => $this->org->id, 'first_name' => 'Ivo', 'last_name' => 'Vet', 'provider_role' => 'vet']);
        $reservation = AppointmentResource::forceCreate([
            'organization_id' => $this->org->id, 'appointment_id' => $vetAppt->id, 'resource_type' => 'practitioner',
            'resource_id' => $practitioner->id, 'starts_at' => $vetAppt->starts_at, 'ends_at' => $vetAppt->ends_at, 'is_active' => true,
        ]);

        $vetAppt->cancelByVet($user, 'Veterinar bolestan');
        $justified->cancelJustified($user, 'Bolest ljubimca');

        $this->assertSame('cancelled_by_vet', $vetAppt->fresh()->status);
        $this->assertSame('Veterinar bolestan', $vetAppt->fresh()->cancellation_reason);
        $this->assertNotNull($vetAppt->fresh()->cancelled_at);
        $this->assertFalse((bool) $reservation->fresh()->is_active, 'the resource slot is freed');
        $this->assertSame('cancelled_justified', $justified->fresh()->status);
        $this->assertTrue($vetAppt->fresh()->isCancelled());
        $this->assertFalse($vetAppt->fresh()->canBeCancelled());
    }

    #[Test]
    public function aFinishedAppointmentCannotBeCancelledByVet(): void
    {
        $done = $this->appointment('completed');

        $this->expectException(\DomainException::class);
        $done->cancelByVet(auth()->user(), 'x');
    }

    #[Test]
    public function newCancelStatusesDoNotBlockTheSlotForConflictChecks(): void
    {
        $at = now()->addDays(3)->setTime(10, 0);
        $a = $this->appointment('cancelled_by_vet', $at);
        $b = $this->appointment('slot_exceeded', (clone $at));

        $conflicts = Appointment::findConflicts((string) $this->org->id, $at, (clone $at)->modify('+30 minutes'), 0, 0);

        $this->assertSame([$b->id], $conflicts->pluck('id')->all());
        $this->assertNotContains($a->id, $conflicts->pluck('id')->all());
    }

    #[Test]
    public function theCommandMarksOnlyOverrunCheckedInAndInProgressAppointments(): void
    {
        $overrun = $this->appointment('in_progress', now()->subHours(2));
        $checkedIn = $this->appointment('checked_in', now()->subHours(3));
        $onTime = $this->appointment('in_progress', now()->subMinutes(10));
        $confirmedPast = $this->appointment('confirmed', now()->subHours(5));
        $done = $this->appointment('completed', now()->subHours(5));

        $this->assertSame(0, Artisan::call('appointments:mark-slot-exceeded'));

        $this->assertSame('slot_exceeded', $overrun->fresh()->status);
        $this->assertSame('slot_exceeded', $checkedIn->fresh()->status);
        $this->assertSame('in_progress', $onTime->fresh()->status);
        $this->assertSame('confirmed', $confirmedPast->fresh()->status, 'a missed confirmed appointment is a manual no-show, not "probijen"');
        $this->assertSame('completed', $done->fresh()->status);
        $this->assertSame(2, DB::table('audit_logs')->where('entity_type', 'appointments')->where('event_type', 'appointments.updated')->where('metadata->status', 'slot_exceeded')->count());
    }

    #[Test]
    public function theCommandRespectsTheGracePeriodAndIsRepeatable(): void
    {
        $appt = $this->appointment('in_progress', now()->subMinutes(50));

        Artisan::call('appointments:mark-slot-exceeded', ['--grace' => 60]);
        $this->assertSame('in_progress', $appt->fresh()->status);

        Artisan::call('appointments:mark-slot-exceeded');
        Artisan::call('appointments:mark-slot-exceeded');
        $this->assertSame('slot_exceeded', $appt->fresh()->status);
    }

    #[Test]
    public function aSlotExceededAppointmentCanStillBeCompleted(): void
    {
        $appt = $this->appointment('in_progress', now()->subHours(2));
        $appt->markSlotExceeded();

        $this->assertTrue($appt->canTransitionTo('completed'));
        $appt->update(['status' => 'completed']);
        $this->assertSame('completed', $appt->fresh()->status);
    }

    #[Test]
    public function statisticsCountEveryStatusAndComputeRates(): void
    {
        foreach (['completed', 'completed', 'no_show', 'slot_exceeded', 'cancelled', 'cancelled_justified', 'cancelled_by_vet', 'cancelled_by_vet'] as $i => $status) {
            $this->appointment($status, now()->addHours($i + 1));
        }
        $other = $this->makeOrg('Druga');
        $this->makeAppointment($other, $this->makeOwner($other, 'o@example.test'), $this->makeAnimal($other, $this->makeOwner($other, 'p@example.test')), 'no_show', now()->addHour());

        $stats = app(AppointmentStatusStatistics::class)->between(now(), now()->addDays(2));

        $this->assertSame(8, $stats['total'], 'the other organization is not counted');
        $this->assertSame(2, $stats['by_status']['completed']);
        $this->assertSame(2, $stats['by_status']['cancelled_by_vet']);
        $this->assertSame(1, $stats['by_status']['cancelled_justified']);
        $this->assertSame(4, $stats['cancelled_total']);
        $this->assertSame(25.0, $stats['no_show_rate'], '1 no-show of 4 held appointments');
        $this->assertSame(25.0, $stats['slot_exceeded_rate']);
    }

    #[Test]
    public function statusLabelsAreLocalizedAndNameTheTermin(): void
    {
        app()->setLocale('sr');
        $this->assertSame('Probijen termin', AppointmentStatuses::label('slot_exceeded'));
        $this->assertSame('Opravdano otkazano', AppointmentStatuses::label('cancelled_justified'));
        $this->assertSame('Otkazano od strane veterinara', AppointmentStatuses::label('cancelled_by_vet'));
        $this->assertCount(count(AppointmentStatuses::ALL), AppointmentStatuses::labels());

        app()->setLocale('en');
        $this->assertSame('Cancelled by veterinarian', AppointmentStatuses::label('cancelled_by_vet'));
        app()->setLocale('sr');
    }

    #[Test]
    public function cancelRightsFollowTheRole(): void
    {
        $appt = $this->appointment('confirmed');
        $reception = $this->memberOf($this->org, 'reception');
        $vet = $this->memberOf($this->org, 'vet');

        $this->assertTrue(Gate::forUser($reception)->allows('appointment.cancel_justified', $appt));
        $this->assertFalse(Gate::forUser($reception)->allows('appointment.cancel_by_vet', $appt));
        $this->assertTrue(Gate::forUser($vet)->allows('appointment.cancel_by_vet', $appt));
        $this->assertFalse(Gate::forUser($vet)->allows('appointment.cancel_justified', $appt));
    }

    #[Test]
    public function statusChangesAreAuditedWithTheStatusOnly(): void
    {
        $appt = $this->appointment('confirmed');
        $appt->cancelByVet(auth()->user(), 'privatni razlog');

        $row = DB::table('audit_logs')->where('entity_type', 'appointments')->where('entity_id', $appt->id)->where('event_type', 'appointments.updated')->latest('id')->first();
        $this->assertNotNull($row);
        $this->assertStringContainsString('cancelled_by_vet', (string) $row->metadata);
        $this->assertStringNotContainsString('privatni razlog', (string) $row->metadata);
    }
}
