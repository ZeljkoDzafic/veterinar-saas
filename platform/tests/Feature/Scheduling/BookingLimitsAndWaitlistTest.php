<?php

namespace Tests\Feature\Scheduling;

use App\Domain\Scheduling\WaitlistService;
use App\Models\Organization;
use App\Models\Waitlist;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/** D-03: booking limits for anonymous requests and the waiting list with time-limited offers. */
class BookingLimitsAndWaitlistTest extends TestCase
{
    use PortFixtures;

    private Organization $org;

    private int $serviceId;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        RateLimiter::clear('x');
        Mail::fake();

        $this->org = $this->makeOrg('Ordinacija L');
        $this->makeSpecies();
        $this->serviceId = DB::table('services')->insertGetId([
            'organization_id' => $this->org->id, 'name' => 'Pregled', 'type' => 'consultation', 'booking_mode' => 'indirect',
            'duration_minutes' => 30, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** @param array<string, mixed> $o */
    private function payload(array $o = []): array
    {
        return array_replace_recursive([
            'service_id' => $this->serviceId,
            'starts_at' => now()->addDays(2)->setTime(10, 0)->toIso8601String(),
            'owner' => ['first_name' => 'Nova', 'last_name' => 'Osoba', 'phone' => '+38761000111', 'email' => 'nova@example.test'],
            'animal' => ['name' => 'Novi', 'species_code' => 'CANINE'],
        ], $o);
    }

    #[Test]
    public function tooLateAndTooFarAheadRequestsAreRefused(): void
    {
        $url = '/api/public/'.$this->org->slug.'/booking/appointments';
        $this->postJson($url, $this->payload(['starts_at' => now()->addMinutes(30)->toIso8601String()]))->assertStatus(422);
        $this->postJson($url, $this->payload(['starts_at' => now()->addDays(400)->toIso8601String()]))->assertStatus(422);
    }

    #[Test]
    public function aPracticeCanTightenTheLimitsAndAPhoneHasAnActiveCap(): void
    {
        $this->org->forceFill(['settings' => ['booking' => ['max_active_per_phone' => 1]]])->save();
        $url = '/api/public/'.$this->org->slug.'/booking/appointments';

        $this->postJson($url, $this->payload())->assertCreated();
        RateLimiter::clear('x');
        $this->postJson($url, $this->payload(['starts_at' => now()->addDays(3)->setTime(11, 0)->toIso8601String()]))->assertStatus(422);
    }

    #[Test]
    public function waitlistEntryIsOfferedAFreedSlotThenExpiresAndPassesOn(): void
    {
        config(['booking.waitlist.offer_hours' => 1]);
        $day = now()->addDays(2)->toDateString();
        $join = fn (string $first, string $email) => $this->postJson('/api/public/'.$this->org->slug.'/booking/waitlist', [
            'service_id' => $this->serviceId, 'date_from' => $day, 'date_to' => $day,
            'owner' => ['first_name' => $first, 'last_name' => 'Cekac', 'phone' => '+3876100'.random_int(1000, 9999), 'email' => $email],
            'animal' => ['name' => $first.' pas', 'species_code' => 'CANINE'],
        ])->assertCreated();
        $join('Prva', 'prva@example.test');
        $join('Druga', 'druga@example.test');

        $owner = $this->makeOwner($this->org, 'zauzet@example.test', 'Zauzet');
        $animal = $this->makeAnimal($this->org, $owner, 'Reks');
        $slot = now()->addDays(2)->setTime(10, 0);
        $appointment = $this->makeAppointment($this->org, $owner, $animal, 'confirmed', $slot);

        $service = app(WaitlistService::class);
        $offered = $service->offerFreed($appointment);
        $this->assertSame('Prva', $offered->owner->first_name);
        $this->assertSame('notified', $offered->status);
        Mail::assertSentCount(1);

        // The first person never answers: the offer expires, the (still free) slot goes to the second.
        $appointment->forceFill(['status' => 'cancelled'])->save();
        DB::table('waitlist')->where('id', $offered->id)->update(['expires_at' => now()->subMinute()]);
        $this->assertSame(1, $service->expireOffers());

        $this->assertSame(['expired', 'notified'], Waitlist::query()->orderBy('id')->pluck('status')->all());
        Mail::assertSentCount(2);
    }
}
