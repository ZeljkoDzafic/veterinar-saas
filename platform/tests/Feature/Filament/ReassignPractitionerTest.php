<?php

namespace Tests\Feature\Filament;

use App\Filament\Practice\Resources\AppointmentResource\Pages\ListAppointments;
use App\Models\Appointment;
use App\Models\Organization;
use App\Models\Practitioner;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\TenderFixtures;
use Tests\TestCase;

/** TB-11: prebacivanje termina na drugog veterinara iz panela (rezervacije resursa, konflikt, audit, izolacija). */
class ReassignPractitionerTest extends TestCase
{
    use TenderFixtures;

    private Organization $org;

    private function vet(Organization $org, string $first, bool $active = true): Practitioner
    {
        return Practitioner::forceCreate(['organization_id' => $org->id, 'first_name' => $first, 'last_name' => 'Vet', 'provider_role' => 'vet', 'is_active' => $active]);
    }

    private function appointmentFor(Practitioner $vet, string $status = 'confirmed', string $when = '+2 days 10:00'): Appointment
    {
        $owner = $this->makeOwner($this->org, uniqid().'@example.test');
        $appointment = $this->makeAppointment($this->org, $owner, $this->makeAnimal($this->org, $owner, 'Reks'), $status, new \DateTimeImmutable($when));
        $appointment->forceFill(['practitioner_id' => $vet->id])->save();
        DB::table('appointment_resources')->insert([
            'organization_id' => $this->org->id, 'appointment_id' => $appointment->id, 'resource_type' => 'practitioner', 'resource_id' => $vet->id,
            'starts_at' => $appointment->starts_at, 'ends_at' => $appointment->ends_at, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $appointment;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = $this->makeOrg('Prebacivanje');
        $this->actAsMember($this->memberOf($this->org, 'reception'), $this->org);
    }

    #[Test]
    public function theAppointmentMovesToTheOtherVeterinarianAndTheReservationFollows(): void
    {
        $a = $this->vet($this->org, 'Aida');
        $b = $this->vet($this->org, 'Bojan');
        $appointment = $this->appointmentFor($a);

        Livewire::test(ListAppointments::class)
            ->callAction(TestAction::make('reassign_practitioner')->table($appointment), ['practitioner_id' => $b->id])
            ->assertNotified(__('scheduling.actions.reassigned'));

        $appointment->refresh();
        $this->assertSame($b->id, $appointment->practitioner_id);
        $this->assertSame('confirmed', $appointment->status);
        $this->assertSame([$b->id], DB::table('appointment_resources')->where('appointment_id', $appointment->id)->where('is_active', true)->pluck('resource_id')->map(fn ($v) => (int) $v)->all());
        $audit = DB::table('audit_logs')->where('event_type', 'appointment.practitioner_reassigned')->first();
        $this->assertNotNull($audit);
        $this->assertSame((int) $appointment->id, (int) $audit->entity_id);
    }

    #[Test]
    public function aBusyTargetKeepsTheAppointmentUntouchedAndSaysSo(): void
    {
        $a = $this->vet($this->org, 'Aida');
        $b = $this->vet($this->org, 'Bojan');
        $appointment = $this->appointmentFor($a);
        $this->appointmentFor($b);

        Livewire::test(ListAppointments::class)
            ->callAction(TestAction::make('reassign_practitioner')->table($appointment), ['practitioner_id' => $b->id])
            ->assertNotified(__('scheduling.actions.reassign_failed'));

        $this->assertSame($a->id, $appointment->refresh()->practitioner_id);
        $this->assertSame(0, DB::table('audit_logs')->where('event_type', 'appointment.practitioner_reassigned')->count());
    }

    #[Test]
    public function theActionIsHiddenForFinishedAppointmentsAndOtherPracticesVeterinariansAreNotOffered(): void
    {
        $a = $this->vet($this->org, 'Aida');
        $done = $this->appointmentFor($a, 'completed');
        $open = $this->appointmentFor($a, 'confirmed', '+3 days 10:00');
        $foreign = $this->vet($this->makeOrg('Tuđa'), 'Strani');

        Livewire::test(ListAppointments::class)
            ->assertActionHidden(TestAction::make('reassign_practitioner')->table($done))
            ->assertActionVisible(TestAction::make('reassign_practitioner')->table($open))
            ->callAction(TestAction::make('reassign_practitioner')->table($open), ['practitioner_id' => $foreign->id])
            ->assertHasActionErrors();

        $this->assertSame($a->id, $open->refresh()->practitioner_id);
    }
}
