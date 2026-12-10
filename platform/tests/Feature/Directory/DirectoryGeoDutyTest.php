<?php

namespace Tests\Feature\Directory;

use App\Domain\Directory\DutyNowResolver;
use App\Models\DirectoryListing;
use App\Models\Organization;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

class DirectoryGeoDutyTest extends TestCase
{
    use PortFixtures;

    private function practice(string $name, string $city, float $lat, float $lng, bool $published = true): Organization
    {
        $org = Organization::forceCreate([
            'name' => $name, 'slug' => strtolower(str_replace(' ', '-', $name)), 'status' => 'active',
            'city' => $city, 'country_code' => null, 'latitude' => $lat, 'longitude' => $lng, 'phone' => '+38761111222',
        ]);
        DirectoryListing::forceCreate([
            'organization_id' => $org->id, 'slug' => $org->slug, 'status' => $published ? 'published' : 'draft',
            'emergency_info' => ['accepts_emergency' => true, 'phone' => '+38761999000'],
        ]);

        return $org;
    }

    private function duty(Organization $org, string $date, string $start, string $end, string $type = 'night'): void
    {
        $user = $this->makeUser('vet'.$org->id.$date.'@example.test');
        $practitioner = DB::table('practitioners')->insertGetId([
            'organization_id' => $org->id, 'user_id' => $user->id, 'first_name' => 'Dr', 'last_name' => 'Vet', 'provider_role' => 'vet',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('emergency_duty_shifts')->insert([
            'organization_id' => $org->id, 'practitioner_id' => $practitioner, 'duty_type' => $type, 'date' => $date,
            'start_time' => $start, 'end_time' => $end, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    #[Test]
    public function geoSearchOrdersByDistanceAndRespectsRadiusAndPublication(): void
    {
        $this->practice('Blizu', 'Sarajevo', 43.8563, 18.4131);
        $this->practice('Daleko', 'Mostar', 43.3438, 17.8078);
        $this->practice('Skrivena', 'Sarajevo', 43.86, 18.42, false);

        $response = $this->postJson('/api/public/practices/search', ['lat' => 43.85, 'lng' => 18.41, 'radius_km' => 30])->assertOk();
        $this->assertSame(['Blizu'], collect($response->json('data'))->pluck('name')->all());
        $this->assertGreaterThanOrEqual(0, $response->json('data.0.distance_km'));

        $all = $this->postJson('/api/public/practices/search', ['lat' => 43.85, 'lng' => 18.41, 'radius_km' => 100])->assertOk();
        $this->assertSame(['Blizu', 'Daleko'], collect($all->json('data'))->pluck('name')->all());
    }

    #[Test]
    public function inputsAreBoundedAndCityWildcardsAreEscaped(): void
    {
        $this->practice('Prva', 'Sarajevo', 43.85, 18.41);

        $this->postJson('/api/public/practices/search', ['lat' => 91, 'lng' => 18])->assertUnprocessable();
        $this->postJson('/api/public/practices/search', ['lat' => 43])->assertUnprocessable();
        $this->postJson('/api/public/practices/search', ['radius_km' => 5000, 'lat' => 43, 'lng' => 18])->assertUnprocessable();
        $this->getJson('/api/public/practices?per_page=100000')->assertUnprocessable();

        $this->assertCount(0, $this->getJson('/api/public/practices?city=%25')->assertOk()->json('data'), 'Znak % nije džoker.');
        $this->assertCount(1, $this->getJson('/api/public/practices?city=sarajev')->assertOk()->json('data'));
        $this->assertSame(50, $this->getJson('/api/public/practices?per_page=50')->assertOk()->json('meta.per_page'));
    }

    #[Test]
    public function emergencyFilterReturnsOnlyPracticesOnDutyNowAndIsNeverCached(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 23:30:00', 'UTC'));
        $onDuty = $this->practice('Dezurna', 'Sarajevo', 43.85, 18.41);
        $notOnDuty = $this->practice('Nedezurna', 'Sarajevo', 43.86, 18.42);
        $future = $this->practice('Sutra', 'Sarajevo', 43.87, 18.43);
        $this->duty($onDuty, '2026-12-10', '20:00:00', '08:00:00');
        $this->duty($notOnDuty, '2026-12-10', '08:00:00', '16:00:00', 'day');
        $this->duty($future, '2026-12-11', '08:00:00', '16:00:00', 'day');

        $response = $this->getJson('/api/public/practices?emergency=1')->assertOk();

        $this->assertSame(['Dezurna'], collect($response->json('data'))->pluck('name')->all());
        $this->assertTrue($response->json('data.0.on_duty_now'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        $list = collect($this->getJson('/api/public/practices')->assertOk()->json('data'))->keyBy('name');
        $this->assertTrue($list['Dezurna']['on_duty_now']);
        $this->assertFalse($list['Nedezurna']['on_duty_now']);
    }

    #[Test]
    public function overnightShiftIsOnDutyAfterMidnightAndStopsAtItsEnd(): void
    {
        $org = $this->practice('Nocna', 'Sarajevo', 43.85, 18.41);
        $this->duty($org, '2026-12-10', '20:00:00', '08:00:00');
        $resolver = app(DutyNowResolver::class);

        $this->assertTrue($resolver->isOnDuty($org->id, CarbonImmutable::parse('2026-12-11 03:00:00', 'UTC')));
        $this->assertFalse($resolver->isOnDuty($org->id, CarbonImmutable::parse('2026-12-11 08:00:00', 'UTC')));
        $this->assertFalse($resolver->isOnDuty($org->id, CarbonImmutable::parse('2026-12-10 19:59:00', 'UTC')));
    }

    #[Test]
    public function aSearchWithCoordinatesLeavesNoCoordinatesInLogsOrQueue(): void
    {
        $this->practice('Blizu', 'Sarajevo', 43.8563, 18.4131);
        Log::spy();
        Queue::fake();

        $this->postJson('/api/public/practices/search', ['lat' => 43.123456, 'lng' => 18.654321, 'radius_km' => 50, 'emergency' => true])->assertOk();

        Queue::assertNothingPushed();
        Log::shouldNotHaveReceived('info');
        Log::shouldNotHaveReceived('warning');
        Log::shouldNotHaveReceived('error');
        Log::shouldNotHaveReceived('debug');
        $this->assertSame(0, DB::table('audit_logs')->count());
    }
}
