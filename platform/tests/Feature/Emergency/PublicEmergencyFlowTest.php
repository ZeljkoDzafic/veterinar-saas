<?php

namespace Tests\Feature\Emergency;

use App\Jobs\ProcessEmergencyTriage;
use App\Models\Organization;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\TestCase;

/**
 * A-05 + A-09 (AUDIT S4, S5; AGENTS rule 6). Every HTTP test runs as the unprivileged app role
 * with no tenant context: the public flow must work through the system scope only.
 */
class PublicEmergencyFlowTest extends TestCase
{
    use UsesRlsRole;

    private const LAT = 43.8563;

    private const LNG = 18.4131;

    private int $orgId;

    private int $foreignOwnerId;

    private int $foreignAnimalId;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('emergency');

        $org = Organization::factory()->create(['phone' => '+38733000111', 'latitude' => 43.86, 'longitude' => 18.41]);
        $this->orgId = $org->id;
        DB::table('directory_listings')->insert([
            'organization_id' => $org->id, 'slug' => 'hitna-'.$org->id, 'status' => 'published',
            'emergency_info' => json_encode(['accepts_emergency' => true]), 'created_at' => now(), 'updated_at' => now(),
        ]);

        // A real patient record of ANOTHER organization: must stay unreachable for an anonymous caller.
        $other = Organization::factory()->create();
        $this->foreignOwnerId = DB::table('owners')->insertGetId([
            'organization_id' => $other->id, 'first_name' => 'Tudji', 'last_name' => 'Vlasnik', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $speciesId = DB::table('species')->insertGetId(['code' => 'DOG', 'category' => 'companion', 'name' => json_encode(['sr' => 'Pas']), 'created_at' => now(), 'updated_at' => now()]);
        $this->foreignAnimalId = DB::table('animals')->insertGetId([
            'organization_id' => $other->id, 'owner_id' => $this->foreignOwnerId, 'species_id' => $speciesId,
            'name' => 'Tudji pas', 'sex' => 'male', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actAsAppRole();
        $this->setDbContext(null);
    }

    private function create(array $extra = [])
    {
        return $this->postJson('/api/public/emergency', array_merge([
            'description' => 'Pas ne diše, krvarenje',
            'caller_name' => 'Marko',
            'caller_phone' => '+38761000000',
        ], $extra));
    }

    #[Test]
    public function creationReturnsAnUnguessableTokenAndNoRowId(): void
    {
        $response = $this->create()->assertCreated();

        $token = $response->json('data.token');
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{48}$/', $token);
        $this->assertNull($response->json('data.id'), 'sequential ids must not be exposed');

        $stored = $this->asOwner(fn () => DB::select('select public_token_hash, organization_id from emergency_cases'));
        $this->assertCount(1, $stored);
        $this->assertSame(hash('sha256', $token), $stored[0]->public_token_hash);
        $this->assertNotSame($token, $stored[0]->public_token_hash, 'only the hash is stored');
        $this->assertNull($stored[0]->organization_id);
    }

    #[Test]
    public function statusIsReadableByTokenOnly(): void
    {
        $token = $this->create()->json('data.token');

        $ok = $this->getJson('/api/public/emergency/'.$token)->assertOk();
        $this->assertArrayNotHasKey('id', $ok->json('data'));
        $this->assertArrayNotHasKey('accepted_by', $ok->json('data'));
        $this->assertArrayNotHasKey('routed_to_practitioner', $ok->json('data'));
        $this->assertArrayNotHasKey('triage_result', $ok->json('data'));

        $caseId = (int) $this->asOwner(fn () => DB::selectOne('select id from emergency_cases'))->id;
        $this->getJson('/api/public/emergency/'.$caseId)->assertNotFound();
        $this->getJson('/api/public/emergency/'.str_repeat('a', 48))->assertNotFound();
    }

    #[Test]
    public function anonymousCallerCannotLinkAnExistingAnimalOrOwner(): void
    {
        $this->create(['animal_id' => $this->foreignAnimalId, 'owner_id' => $this->foreignOwnerId])->assertCreated();

        $case = $this->asOwner(fn () => DB::selectOne('select animal_id, owner_id from emergency_cases'));
        $this->assertNull($case->animal_id);
        $this->assertNull($case->owner_id);
    }

    #[Test]
    public function anonymousIdsAreNotValidatedAgainstTheDatabase(): void
    {
        // No `exists:` oracle: a real foreign id and a nonexistent id behave identically.
        $real = $this->create(['animal_id' => $this->foreignAnimalId]);
        $fake = $this->create(['animal_id' => 99999999]);

        $this->assertSame($real->getStatusCode(), $fake->getStatusCode());
    }

    #[Test]
    public function coordinatesNeverReachTheQueuePayloadOrTheDatabase(): void
    {
        Queue::fake();

        $this->create(['lat' => self::LAT, 'lng' => self::LNG, 'species' => 'DOG'])->assertCreated();

        Queue::assertPushed(ProcessEmergencyTriage::class, function (ProcessEmergencyTriage $job) {
            $ctor = array_map(fn ($p) => $p->getName(), (new \ReflectionMethod($job, '__construct'))->getParameters());
            $this->assertSame(['caseId'], $ctor, 'queue payload is the case id only');
            $serialized = serialize($job);
            foreach (['43.85', '18.41', 'Pas ne diše', '38761000000', 'Marko'] as $leak) {
                $this->assertStringNotContainsString($leak, $serialized);
            }

            return true;
        });

        $dump = json_encode($this->asOwner(fn () => DB::select('select * from emergency_cases')));
        $this->assertStringNotContainsString('43.8563', $dump);
        $this->assertStringNotContainsString('18.4131', $dump);
    }

    #[Test]
    public function ownersAndAnimalsHaveNoCoordinateColumns(): void
    {
        foreach (['owners', 'animals'] as $table) {
            foreach (['latitude', 'longitude', 'lat', 'lng', 'geocode_status', 'geocode_expires_at'] as $column) {
                $this->assertFalse(Schema::hasColumn($table, $column), "{$table}.{$column} must not exist (AGENTS rule 6)");
            }
        }
    }

    #[Test]
    public function triageRoutesToANearbyPracticeFromStoredCandidatesOnly(): void
    {
        $this->create(['lat' => self::LAT, 'lng' => self::LNG])->assertCreated();

        $case = $this->asOwner(fn () => DB::selectOne('select * from emergency_cases'));
        $this->assertSame($this->orgId, (int) $case->routed_to_organization_id);
        $this->assertSame('routed', $case->status);

        $metadata = json_decode($case->metadata, true);
        $this->assertSame($this->orgId, $metadata['route_candidates'][0]['organization_id']);
        $this->assertIsInt($metadata['route_candidates'][0]['distance_km'], 'distance is rounded to whole km');
    }

    #[Test]
    public function creationIsRateLimited(): void
    {
        $codes = [];
        for ($i = 0; $i < 12; $i++) {
            $codes[] = $this->create()->getStatusCode();
        }

        $this->assertContains(429, $codes);
        $this->assertSame(201, $codes[0]);
    }

    #[Test]
    public function directoryAndSpeciesWorkWithoutTenantContextUnderTheAppRole(): void
    {
        $this->getJson('/api/public/species')->assertOk();
        $this->getJson('/api/public/practices')->assertOk()->assertJsonPath('meta.total', 1);
    }
}
