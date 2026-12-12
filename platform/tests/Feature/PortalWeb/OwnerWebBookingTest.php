<?php

namespace Tests\Feature\PortalWeb;

use App\Jobs\DeliverPortalOtp;
use App\Models\Animal;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\Practitioner;
use App\Models\Schedule;
use App\Models\Service;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/** Spec 007: booking from the web portal goes through the existing OwnerBookingService (no second booking path). */
class OwnerWebBookingTest extends TestCase
{
    use PortFixtures;
    use UsesRlsRole;

    private Organization $org;

    private Owner $owner;

    private Owner $other;

    private Animal $pet;

    private Animal $otherPet;

    private Service $direct;

    private Service $foreign;

    private string $day;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        RateLimiter::clear('x');

        $this->org = $this->makeOrg('Ambulanta Alfa');
        $orgB = $this->makeOrg('Ambulanta Beta');
        $this->owner = $this->makeOwner($this->org, 'a@example.test', 'Ana');
        $this->owner->update(['phone' => '+38761111111']);
        $this->other = $this->makeOwner($this->org, 'o@example.test', 'Ognjen');
        $this->other->update(['phone' => '+38761222222']);
        $this->pet = $this->makeAnimal($this->org, $this->owner, 'Reks');
        $this->otherPet = $this->makeAnimal($this->org, $this->other, 'Tudja');
        $vet = Practitioner::forceCreate(['organization_id' => $this->org->id, 'first_name' => 'Vera', 'last_name' => 'Vet', 'title' => 'dr', 'provider_role' => 'vet', 'is_active' => true]);
        $svc = fn (Organization $o, string $name) => Service::forceCreate([
            'organization_id' => $o->id, 'name' => $name, 'type' => 'consultation', 'booking_mode' => 'direct',
            'duration_minutes' => 30, 'buffer_before_minutes' => 0, 'buffer_after_minutes' => 0, 'is_active' => true,
        ]);
        $this->direct = $svc($this->org, 'Pregled');
        $this->foreign = $svc($orgB, 'Tudja usluga');
        foreach (range(0, 6) as $dow) {
            Schedule::forceCreate(['organization_id' => $this->org->id, 'practitioner_id' => $vet->id, 'name' => 'Radno vrijeme', 'day_of_week' => $dow, 'start_time' => '08:00:00', 'end_time' => '12:00:00', 'is_active' => true]);
        }
        $this->day = now()->addDays(3)->toDateString();

        $this->actAsAppRole();
        $this->setDbContext(null);

        Queue::fake();
        $this->post('/moj-portal/prijava', ['phone' => '+38761111111']);
        $code = null;
        Queue::assertPushed(DeliverPortalOtp::class, function (DeliverPortalOtp $j) use (&$code) {
            $code = $j->code;

            return true;
        });
        $this->post('/moj-portal/prijava/kod', ['code' => $code])->assertRedirect('/moj-portal');
    }

    #[Test]
    public function theWizardListsOnlyMyPetsAndMyPracticesServicesThenOffersSlots(): void
    {
        $page = $this->get('/moj-portal/termini/novi')->assertOk();
        $page->assertSee('Reks')->assertSee('Pregled')->assertDontSee('Tudja')->assertDontSee('Tudja usluga');

        $url = '/moj-portal/termini/novi?animal='.$this->pet->id.'&service='.$this->direct->id.'&date='.$this->day;
        $slots = $this->get($url)->assertOk()->assertSee('name="starts_at"', false)->assertSee('09:00');
        $slots->assertSee(route('portal.appointments.store'), false);
    }

    #[Test]
    public function bookingGoesThroughTheServiceAndTheOwnerSeesItConfirmed(): void
    {
        $startsAt = $this->day.'T09:00:00+00:00';
        $this->post('/moj-portal/termini', ['animal_id' => $this->pet->id, 'service_id' => $this->direct->id, 'starts_at' => $startsAt])
            ->assertRedirect('/moj-portal/termini')->assertSessionHas('status');

        $row = $this->asOwner(fn () => DB::table('appointments')->where('owner_id', $this->owner->id)->first());
        $this->assertNotNull($row);
        $this->assertSame('confirmed', $row->status);
        $this->assertSame(1, (int) $this->asOwner(fn () => DB::table('audit_logs')->where('event_type', 'portal.appointment_booked')->count()));

        $this->get('/moj-portal/termini')->assertOk()->assertSee('Pregled')->assertSee('Reks');
        // the slot is gone for the next person
        $this->get('/moj-portal/termini/novi?animal='.$this->pet->id.'&service='.$this->direct->id.'&date='.$this->day)->assertOk()->assertDontSee('value="'.$startsAt.'"', false);
        $this->post('/moj-portal/termini', ['animal_id' => $this->pet->id, 'service_id' => $this->direct->id, 'starts_at' => $startsAt])->assertSessionHasErrors('action');
    }

    #[Test]
    public function aForeignPetOrServiceOrAPastTimeCannotBeBooked(): void
    {
        $startsAt = $this->day.'T09:00:00+00:00';
        $this->post('/moj-portal/termini', ['animal_id' => $this->otherPet->id, 'service_id' => $this->direct->id, 'starts_at' => $startsAt])->assertSessionHasErrors('action');
        $this->post('/moj-portal/termini', ['animal_id' => $this->pet->id, 'service_id' => $this->foreign->id, 'starts_at' => $startsAt])->assertSessionHasErrors('action');
        $this->post('/moj-portal/termini', ['animal_id' => $this->pet->id, 'service_id' => $this->direct->id, 'starts_at' => now()->subDay()->toIso8601String()])->assertSessionHasErrors('action');
        $this->post('/moj-portal/termini', ['animal_id' => 'x'])->assertSessionHasErrors(['animal_id', 'service_id', 'starts_at']);
        $this->assertSame(0, $this->asOwner(fn () => DB::table('appointments')->count()));
    }
}
