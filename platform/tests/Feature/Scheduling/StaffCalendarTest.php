<?php

namespace Tests\Feature\Scheduling;

use App\Domain\Scheduling\StaffCalendar;
use App\Filament\Practice\Pages\AppointmentCalendar;
use App\Models\Appointment;
use App\Models\Organization;
use App\Models\Practitioner;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\TenderFixtures;
use Tests\TestCase;

class StaffCalendarTest extends TestCase
{
    use TenderFixtures, UsesRlsRole;

    private Organization $org;

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = $this->makeOrg('Ambulanta');
        $this->actAsMember($this->memberOf($this->org, 'vet'), $this->org);
    }

    private function appt(Organization $org, string $status, string $datetime, ?Practitioner $by = null): Appointment
    {
        $owner = $this->makeOwner($org, uniqid().'@example.test');
        $appt = $this->makeAppointment($org, $owner, $this->makeAnimal($org, $owner, 'Reks'), $status, new \DateTimeImmutable($datetime));
        if ($by !== null) {
            $appt->forceFill(['practitioner_id' => $by->id])->save();
        }

        return $appt;
    }

    #[Test]
    public function rangesCoverDayWeekAndMonthGridsWithWeeksStartingOnMonday(): void
    {
        $calendar = new StaffCalendar;
        $anchor = CarbonImmutable::parse('2026-12-11'); // Friday

        [$from, $to] = $calendar->range('day', $anchor);
        $this->assertSame(['2026-12-11', '2026-12-11'], [$from->toDateString(), $to->toDateString()]);

        [$from, $to] = $calendar->range('week', $anchor);
        $this->assertSame(['2026-12-07', '2026-12-13'], [$from->toDateString(), $to->toDateString()]);
        $this->assertCount(7, $calendar->days('week', $anchor));

        $days = $calendar->days('month', $anchor);
        $this->assertSame('2026-11-30', $days[0]->toDateString(), 'December 2026 starts on Tuesday, the grid on the Monday before');
        $this->assertSame('2027-01-03', end($days)->toDateString());
        $this->assertSame(0, count($days) % 7);
        $this->assertSame('week', $calendar->normalize('year'), 'unknown view falls back to week');
    }

    #[Test]
    public function shiftingMovesByTheViewUnit(): void
    {
        $calendar = new StaffCalendar;
        $anchor = CarbonImmutable::parse('2026-01-31');

        $this->assertSame('2026-02-01', $calendar->shift('day', $anchor, 1)->toDateString());
        $this->assertSame('2026-01-24', $calendar->shift('week', $anchor, -1)->toDateString());
        $this->assertSame('2026-02-28', $calendar->shift('month', $anchor, 1)->toDateString(), 'no month overflow');
    }

    #[Test]
    public function appointmentsAreGroupedByDayFilteredByPractitionerAndCancelledAreHidden(): void
    {
        $vetA = Practitioner::forceCreate(['organization_id' => $this->org->id, 'first_name' => 'Ana', 'last_name' => 'A', 'provider_role' => 'vet']);
        $vetB = Practitioner::forceCreate(['organization_id' => $this->org->id, 'first_name' => 'Ben', 'last_name' => 'B', 'provider_role' => 'vet']);
        $this->appt($this->org, 'confirmed', '2026-12-10 09:00', $vetA);
        $this->appt($this->org, 'confirmed', '2026-12-10 11:00', $vetB);
        $this->appt($this->org, 'cancelled_by_vet', '2026-12-10 12:00', $vetA);
        $this->appt($this->org, 'confirmed', '2026-12-20 12:00', $vetA); // outside the week

        $calendar = new StaffCalendar;
        $anchor = CarbonImmutable::parse('2026-12-11');

        $week = $calendar->appointmentsByDay('week', $anchor);
        $this->assertSame(['2026-12-10'], $week->keys()->all());
        $this->assertSame(['09:00', '11:00'], $week['2026-12-10']->pluck('start')->all());

        $this->assertCount(1, $calendar->appointmentsByDay('week', $anchor, $vetA->id)['2026-12-10']);
        $this->assertCount(3, $calendar->appointmentsByDay('week', $anchor, null, true)['2026-12-10']);
        $this->assertCount(0, $calendar->appointmentsByDay('day', $anchor));
    }

    #[Test]
    public function theCalendarNeverShowsAnotherOrganizationsAppointments(): void
    {
        $other = $this->makeOrg('Druga');
        $this->appt($this->org, 'confirmed', '2026-12-10 09:00');
        $this->appt($other, 'confirmed', '2026-12-10 10:00');

        $byDay = (new StaffCalendar)->appointmentsByDay('week', CarbonImmutable::parse('2026-12-11'));
        $this->assertCount(1, $byDay['2026-12-10']);

        // and at database level, as the runtime role
        $this->actAsAppRole();
        $this->setDbContext($this->org->id);
        $this->assertSame(1, DB::table('appointments')->count());
    }

    #[Test]
    public function thePageRendersAllThreeViewsForStaffAndOffersNavigation(): void
    {
        $this->appt($this->org, 'slot_exceeded', now()->toDateString().' 09:00');

        $this->assertTrue(AppointmentCalendar::canAccess());

        $page = Livewire::test(AppointmentCalendar::class)
            ->assertSee('Reks')
            ->assertSee('Probijen termin')
            ->assertSeeHtml('data-testid="calendar-grid"');

        $page->call('setViewMode', 'day')->assertSet('view_mode', 'day')->assertSee('Reks');
        $page->call('setViewMode', 'month')->assertSet('view_mode', 'month')->assertSee('Reks');
        $page->call('setViewMode', 'bogus')->assertSet('view_mode', 'week');

        $before = $page->get('date');
        $page->call('next')->assertNotSet('date', $before);
        $page->call('today')->assertSet('date', now()->toDateString());
    }

    #[Test]
    public function aNonMemberCannotOpenThePage(): void
    {
        $outsider = $this->makeUser('outsider@example.test');
        $this->actingAs($outsider);
        app(TenantContext::class)->clearDatabaseContext();

        $this->assertFalse(AppointmentCalendar::canAccess());
    }
}
