<?php

namespace Tests\Feature\Directory;

use App\Models\EmergencyDutyShift;
use App\Models\Organization;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\TestCase;

/**
 * A-12 + A-15 (AUDIT N6, N9; AGENTS rule 6): the public directory and emergency routing under the
 * unprivileged runtime role. Coordinates never travel in a URL; the cross-tenant public read goes
 * through the reviewed SystemContext only and answers with allow-listed fields.
 */
class PublicDirectoryUnderRlsTest extends TestCase
{
    use UsesRlsRole;

    private int $publishedId;

    private int $draftId;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('x');

        $published = Organization::factory()->create(['name' => 'Javna', 'status' => 'active', 'latitude' => 43.86, 'longitude' => 18.41, 'phone' => '+38733111222']);
        $draft = Organization::factory()->create(['name' => 'Skica', 'status' => 'active', 'latitude' => 43.861, 'longitude' => 18.411]);
        $this->publishedId = $published->id;
        $this->draftId = $draft->id;

        foreach ([[$published, 'published'], [$draft, 'draft']] as [$org, $status]) {
            DB::table('directory_listings')->insert([
                'organization_id' => $org->id, 'slug' => 'ord-'.$org->id, 'status' => $status,
                'emergency_info' => json_encode(['accepts_emergency' => true]), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->actAsAppRole();
        $this->setDbContext(null);
    }

    #[Test]
    public function withoutTheSystemScopeTheAppRoleSeesNoOrganizationAtAll(): void
    {
        // Proof that RLS is really in force for this role; the public routes below work only
        // because they run inside SystemContext.
        $this->assertSame(0, DB::table('organizations')->count());
        $this->assertSame(0, DB::table('directory_listings')->count());
    }

    #[Test]
    public function publicSearchReturnsOnlyPublishedPracticesWithAllowListedFields(): void
    {
        $response = $this->getJson('/api/public/practices')->assertOk();

        $this->assertSame(['Javna'], collect($response->json('data'))->pluck('name')->all());
        $keys = array_keys($response->json('data.0'));
        foreach (['tax_id', 'organization_id', 'settings', 'owner_id', 'created_at'] as $private) {
            $this->assertNotContains($private, $keys);
        }
    }

    #[Test]
    public function coordinatesInTheQueryStringAreRefusedOnEveryPublicRoute(): void
    {
        $this->getJson('/api/public/practices?lat=43.85&lng=18.41')->assertStatus(422);
        $this->getJson('/api/public/practices?latitude=43.85')->assertStatus(422);
        $this->getJson('/api/public/emergency-numbers?lng=18.41')->assertStatus(422);
        $this->getJson('/api/public/emergency/'.str_repeat('a', 48).'?lat=1')->assertStatus(422);
        // The former GET endpoint no longer exists at all (405), with or without a query string.
        $this->getJson('/api/public/emergency/nearby')->assertStatus(405);
        $this->getJson('/api/public/emergency/nearby?lat=43.85&lng=18.41')->assertStatus(405);
    }

    #[Test]
    public function geoSearchAndNearbyWorkWithTheCoordinatesInThePostBody(): void
    {
        $search = $this->postJson('/api/public/practices/search', ['lat' => 43.85, 'lng' => 18.41, 'radius_km' => 30])->assertOk();
        $this->assertSame(['Javna'], collect($search->json('data'))->pluck('name')->all());

        $nearby = $this->postJson('/api/public/emergency/nearby', ['lat' => 43.85, 'lng' => 18.41])->assertOk();
        $this->assertSame([$this->publishedId], collect($nearby->json('data'))->pluck('id')->all());
    }

    #[Test]
    public function coordinatesInABodyNeverReachLogsQueueOrDatabase(): void
    {
        Log::spy();
        Queue::fake();

        $this->postJson('/api/public/practices/search', ['lat' => 43.123456, 'lng' => 18.654321])->assertOk();
        $this->postJson('/api/public/emergency/nearby', ['lat' => 43.123456, 'lng' => 18.654321])->assertOk();

        Queue::assertNothingPushed();
        foreach (['info', 'warning', 'error', 'debug', 'notice'] as $level) {
            Log::shouldNotHaveReceived($level);
        }
        $this->assertSame(0, DB::table('audit_logs')->count());
    }

    #[Test]
    public function nearbyMarksAPracticeOnDutyThroughAnOvernightShift(): void
    {
        // Used to fail with a 500: the 'time' cast left a string and the router called ->format() on it.
        $this->travelTo(CarbonImmutable::parse('2026-12-11 02:30:00', 'UTC'));
        $this->asOwner(function () {
            $practitioner = DB::table('practitioners')->insertGetId([
                'organization_id' => $this->publishedId, 'first_name' => 'Dr', 'last_name' => 'Vet', 'provider_role' => 'vet',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('emergency_duty_shifts')->insert([
                'organization_id' => $this->publishedId, 'practitioner_id' => $practitioner, 'duty_type' => 'night',
                'date' => '2026-12-10', 'start_time' => '20:00:00', 'end_time' => '08:00:00', 'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        $nearby = $this->postJson('/api/public/emergency/nearby', ['lat' => 43.85, 'lng' => 18.41])->assertOk();

        $this->assertTrue($nearby->json('data.0.has_duty_shift'));
    }

    #[Test]
    public function dutyShiftTimesAreWellDefinedWithoutABrokenTimeCast(): void
    {
        $shift = new EmergencyDutyShift(['date' => '2026-12-10', 'start_time' => '20:00:00', 'end_time' => '08:00:00']);

        $this->assertSame('2026-12-10 20:00:00', $shift->startsAt('UTC')->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-11 08:00:00', $shift->endsAt('UTC')->format('Y-m-d H:i:s'));
        $this->assertTrue($shift->isActiveAt(CarbonImmutable::parse('2026-12-11 07:59:00', 'UTC')));
        $this->assertFalse($shift->isActiveAt(CarbonImmutable::parse('2026-12-11 08:00:00', 'UTC')));
        $this->assertFalse($shift->isActiveAt(CarbonImmutable::parse('2026-12-10 19:00:00', 'UTC')));
    }
}
