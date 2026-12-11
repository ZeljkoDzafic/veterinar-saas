<?php

namespace Tests\Feature\Portal;

use App\Domain\Push\PushSender;
use App\Models\LabSample;
use App\Models\Notification;
use App\Models\Organization;
use App\Models\OutboxEvent;
use App\Models\Owner;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\PortFixtures;
use Tests\Support\TenantRowFactory;
use Tests\TestCase;

/**
 * 005 owner portal: livestock (farms, herds, ear tags, health and reproductive events, withdrawal
 * periods), samples/lab and the pet-owner extras. Every request runs as the unprivileged app role
 * under owner-scoped RLS; the key proof is that owner A never sees anything of owner B.
 */
class OwnerPortalLivestockSamplesTest extends TestCase
{
    use PortFixtures;
    use UsesRlsRole;

    private Organization $org;

    private Organization $orgB;

    private Owner $ownerA;

    private Owner $ownerA2;

    private Owner $ownerB;

    /** @var array<string, int> */
    private array $farm = [];

    private int $speciesId;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        RateLimiter::clear('x');

        $this->org = $this->makeOrg('Ambulanta A');
        $this->orgB = $this->makeOrg('Ambulanta B');
        $this->ownerA = $this->makeOwner($this->org, 'a@example.test', 'Ana');
        $this->ownerA2 = $this->makeOwner($this->org, 'a2@example.test', 'Ante');
        $this->ownerB = $this->makeOwner($this->orgB, 'b@example.test', 'Bosa');
        $this->speciesId = $this->makeSpecies()->id;

        foreach (['a' => [$this->org, $this->ownerA], 'a2' => [$this->org, $this->ownerA2], 'b' => [$this->orgB, $this->ownerB]] as $k => [$org, $owner]) {
            $this->farm[$k] = (int) $this->asOwnerWithoutFks(fn () => TenantRowFactory::insert('farms', [
                'organization_id' => $org->id, 'owner_id' => $owner->id, 'name' => 'Farma '.$k, 'is_active' => true, 'deleted_at' => null,
            ]));
        }

        $this->actAsAppRole();
        $this->setDbContext(null);
    }

    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        Auth::shouldUse('web');
        foreach (['portal', 'sanctum'] as $guard) {
            $instance = $this->app['auth']->guard($guard);
            if (method_exists($instance, 'forgetUser')) {
                $instance->forgetUser();
            }
        }

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    /** @return array<string, string> */
    private function bearer(Owner $owner): array
    {
        $token = $this->asOwner(fn () => $owner->createToken('t', ['portal', 'org:'.$owner->organization_id, 'owner:'.$owner->id]))->plainTextToken;

        return ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'];
    }

    /** @param array<string, mixed> $row */
    private function insert(string $table, array $row): int
    {
        return (int) $this->asOwnerWithoutFks(fn () => TenantRowFactory::insert($table, $row + ['deleted_at' => null]));
    }

    private function earTag(string $farmKey, Organization $org, string $tag): int
    {
        return $this->insert('herd_animals', ['organization_id' => $org->id, 'farm_id' => $this->farm[$farmKey], 'species_id' => $this->speciesId, 'ear_tag' => $tag, 'sex' => 'female', 'status' => 'active']);
    }

    private function sample(Owner $owner, string $code, bool $released, string $status = 'completed'): int
    {
        return $this->insert('lab_samples', [
            'organization_id' => $owner->organization_id, 'owner_id' => $owner->id, 'farm_id' => $this->farm[$owner->id === $this->ownerA->id ? 'a' : ($owner->id === $this->ownerA2->id ? 'a2' : 'b')],
            'sample_code' => $code, 'sample_type' => 'krv', 'collected_at' => now()->subDay(), 'collected_by_name' => 'Dr. Vet',
            'tests_requested' => json_encode(['Brucella']), 'status' => $status, 'external_lab_name' => 'Vanjski lab', 'released_to_owner' => $released,
            'results' => json_encode([['name' => 'Brucella', 'value' => 'negativno', 'unit' => '', 'ref_low' => '', 'ref_high' => '', 'flag' => 'N']]),
            'veterinarian_note' => 'Sve uredno.',
        ]);
    }

    // ---------------------------------------------------------------- livestock

    #[Test]
    public function aFarmerSeesOnlyTheirOwnFarmsHerdsAnimalsAndEvents(): void
    {
        $tagA = $this->earTag('a', $this->org, 'BA-0001');
        $this->earTag('a2', $this->org, 'BA-0002');
        $this->earTag('b', $this->orgB, 'BA-0003');
        $this->insert('farm_herds', ['organization_id' => $this->org->id, 'farm_id' => $this->farm['a'], 'species_id' => $this->speciesId, 'name' => 'Muzare', 'head_count' => 12, 'is_active' => true]);
        $this->insert('farm_herds', ['organization_id' => $this->org->id, 'farm_id' => $this->farm['a2'], 'species_id' => $this->speciesId, 'name' => 'Tudje stado', 'head_count' => 5, 'is_active' => true]);
        $this->insert('herd_health_events', ['organization_id' => $this->org->id, 'farm_id' => $this->farm['a'], 'event_type' => 'vaccination', 'title' => 'Vakcinacija stada', 'performed_at' => now()->subDays(3), 'owner_visible' => true]);
        $this->insert('herd_health_events', ['organization_id' => $this->org->id, 'farm_id' => $this->farm['a'], 'event_type' => 'inspection', 'title' => 'Interni pregled', 'performed_at' => now()->subDays(2), 'owner_visible' => false]);
        $this->insert('herd_health_events', ['organization_id' => $this->org->id, 'farm_id' => $this->farm['a2'], 'event_type' => 'treatment', 'title' => 'Tudji tretman', 'performed_at' => now(), 'owner_visible' => true]);
        $this->insert('reproductive_events', ['organization_id' => $this->org->id, 'farm_id' => $this->farm['a'], 'herd_animal_id' => $tagA, 'event_type' => 'insemination', 'event_date' => now()->subDays(30)->toDateString(), 'expected_calving_date' => now()->addDays(250)->toDateString(), 'owner_visible' => true]);

        $h = $this->bearer($this->ownerA);
        $farms = $this->getJson('/api/portal/farms', $h)->assertOk();
        $this->assertSame(['Farma a'], collect($farms->json('data'))->pluck('name')->all());
        $this->assertSame(['Muzare'], collect($farms->json('data.0.herds'))->pluck('name')->all());

        $this->assertSame(['BA-0001'], collect($this->getJson('/api/portal/farms/'.$this->farm['a'].'/animals', $h)->assertOk()->json('data'))->pluck('ear_tag')->all());
        // only the owner-visible event; the internal one stays hidden
        $this->assertSame(['Vakcinacija stada'], collect($this->getJson('/api/portal/farms/'.$this->farm['a'].'/health-events', $h)->assertOk()->json('data'))->pluck('title')->all());
        $this->getJson('/api/portal/farms/'.$this->farm['a'].'/reproductive-events', $h)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.ear_tag', 'BA-0001');

        // a foreign farm (same practice, other practice) is the same 404 on every sub-resource
        foreach (['a2', 'b'] as $other) {
            foreach (['animals', 'health-events', 'reproductive-events'] as $part) {
                $this->getJson('/api/portal/farms/'.$this->farm[$other].'/'.$part, $h)->assertNotFound();
            }
        }
    }

    #[Test]
    public function withdrawalPeriodsAreShownWithExpiryActiveWarningAndDisclaimer(): void
    {
        $base = ['organization_id' => $this->org->id, 'confirmed_by' => 1, 'confirmed_at' => now(), 'rule_version' => 'v1', 'rule_version_verified' => true];
        $this->insert('withdrawal_confirmations', $base + ['farm_id' => $this->farm['a'], 'product_key' => 'x', 'product_name' => 'Lijek aktivan', 'administered_at' => now()->subDay(), 'meat_until' => now()->addDays(10), 'milk_until' => now()->addDays(3), 'eggs_until' => null]);
        $this->insert('withdrawal_confirmations', $base + ['farm_id' => $this->farm['a'], 'product_key' => 'y', 'product_name' => 'Lijek istekao', 'administered_at' => now()->subDays(40), 'meat_until' => now()->subDays(20), 'milk_until' => now()->subDays(30), 'eggs_until' => null]);
        $this->insert('withdrawal_confirmations', $base + ['farm_id' => $this->farm['a2'], 'product_key' => 'z', 'product_name' => 'Tudji lijek', 'administered_at' => now(), 'meat_until' => now()->addDays(9), 'milk_until' => null, 'eggs_until' => null]);

        $all = $this->getJson('/api/portal/withdrawals', $this->bearer($this->ownerA))->assertOk();
        $this->assertEqualsCanonicalizing(['Lijek aktivan', 'Lijek istekao'], collect($all->json('data'))->pluck('product_name')->all());
        $this->assertNotEmpty($all->json('disclaimer'));

        $active = $this->getJson('/api/portal/withdrawals?active=1', $this->bearer($this->ownerA))->assertOk();
        $this->assertSame(['Lijek aktivan'], collect($active->json('data'))->pluck('product_name')->all());
        $this->assertTrue($active->json('data.0.milk.active'));
        $this->assertNotNull($active->json('data.0.meat.until'));
        $this->assertNull($active->json('data.0.eggs'));
    }

    // ---------------------------------------------------------------- samples

    #[Test]
    public function anUnreleasedSampleIsInvisibleAndAReleasedOneShowsEverythingTheOwnerNeeds(): void
    {
        $hidden = $this->sample($this->ownerA, 'U-1', false, 'received');
        $shown = $this->sample($this->ownerA, 'U-2', true);
        $h = $this->bearer($this->ownerA);

        $this->assertSame(['U-2'], collect($this->getJson('/api/portal/samples', $h)->assertOk()->json('data'))->pluck('sample_code')->all());
        $this->getJson('/api/portal/samples/'.$hidden, $h)->assertNotFound();

        $this->getJson('/api/portal/samples/'.$shown, $h)->assertOk()
            ->assertJsonPath('data.sample_type', 'krv')
            ->assertJsonPath('data.collected_by', 'Dr. Vet')
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.external_lab_name', 'Vanjski lab')
            ->assertJsonPath('data.tests_requested.0', 'Brucella')
            ->assertJsonPath('data.results.0.name', 'Brucella')
            ->assertJsonPath('data.veterinarian_note', 'Sve uredno.');
    }

    #[Test]
    public function resultsAreWithheldWhileTheSampleIsNotCompleted(): void
    {
        $id = $this->sample($this->ownerA, 'U-3', true, 'in_progress');

        $this->getJson('/api/portal/samples/'.$id, $this->bearer($this->ownerA))->assertOk()
            ->assertJsonPath('data.status', 'in_progress')
            ->assertJsonPath('data.results', []);
    }

    #[Test]
    public function ownerANeverSeesOwnerBsSamplesNotEvenReleasedOnes(): void
    {
        $this->sample($this->ownerA, 'A-1', true);
        $sameOrgOther = $this->sample($this->ownerA2, 'A2-1', true);
        $otherOrg = $this->sample($this->ownerB, 'B-1', true);
        $h = $this->bearer($this->ownerA);

        $this->assertSame(['A-1'], collect($this->getJson('/api/portal/samples', $h)->json('data'))->pluck('sample_code')->all());
        $this->getJson('/api/portal/samples/'.$sameOrgOther, $h)->assertNotFound();
        $this->getJson('/api/portal/samples/'.$otherOrg, $h)->assertNotFound();
    }

    #[Test]
    public function releasingACompletedSampleNotifiesTheOwnerExactlyOnceAndOnlyThatOwnerSeesIt(): void
    {
        $sample = $this->asOwner(fn () => LabSample::create([
            'organization_id' => $this->org->id, 'owner_id' => $this->ownerA->id, 'farm_id' => $this->farm['a'],
            'sample_code' => 'N-1', 'sample_type' => 'mlijeko', 'collected_at' => now(), 'status' => 'received',
        ]));
        $this->assertSame(0, $this->asOwner(fn () => Notification::query()->count()));

        $this->asOwner(function () use ($sample) {
            $sample->update(['status' => 'completed', 'reported_at' => now(), 'released_to_owner' => true]);
            $sample->update(['veterinarian_note' => 'Naknadna napomena']);
        });

        $this->assertSame(1, $this->asOwner(fn () => Notification::query()->where('type', 'lab_sample.result_ready')->count()));
        $this->assertSame(1, $this->asOwner(fn () => OutboxEvent::query()->where('event_type', 'lab_sample.result_ready')->count()));
        $this->assertNotNull($this->asOwner(fn () => $sample->fresh()->owner_notified_at));
        $this->assertNotNull($this->asOwner(fn () => $sample->fresh()->released_at));

        $mine = $this->getJson('/api/portal/notifications', $this->bearer($this->ownerA))->assertOk();
        $this->assertCount(1, $mine->json('data'));
        $this->assertStringContainsString('N-1', $mine->json('data.0.body'));
        $this->getJson('/api/portal/notifications', $this->bearer($this->ownerA2))->assertOk()->assertJsonCount(0, 'data');

        $id = $mine->json('data.0.id');
        $this->postJson('/api/portal/notifications/'.$id.'/read', [], $this->bearer($this->ownerA2))->assertNotFound();
        $this->postJson('/api/portal/notifications/'.$id.'/read', [], $this->bearer($this->ownerA))->assertOk();
    }

    #[Test]
    public function aSampleNeedsASubject(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->asOwner(fn () => LabSample::create([
            'organization_id' => $this->org->id, 'owner_id' => $this->ownerA->id,
            'sample_code' => 'X', 'sample_type' => 'krv', 'collected_at' => now(),
        ]));
    }

    #[Test]
    public function theOwnerRoleCannotWriteLivestockOrSampleRows(): void
    {
        $this->asOwnerWithoutFks(fn () => null);
        DB::statement("select set_config('app.current_owner_id', ?, false)", [(string) $this->ownerA->id]);
        $id = $this->sample($this->ownerA, 'W-1', true);
        DB::statement("select set_config('app.current_owner_id', ?, false)", [(string) $this->ownerA->id]);

        $this->assertSame(1, (int) DB::selectOne('select count(*) c from lab_samples')->c, 'the owner context must see exactly their own released sample');
        foreach (['lab_samples', 'farms', 'herd_animals', 'withdrawal_confirmations'] as $table) {
            $this->assertSame(0, DB::update("UPDATE {$table} SET created_at = now()"), $table.' must not be updatable by an owner');
            $this->assertSame(0, DB::delete("DELETE FROM {$table}"), $table.' must not be deletable by an owner');
        }
        $this->assertGreaterThan(0, $id);
    }

    // ---------------------------------------------------------------- pet owner extras

    #[Test]
    public function remindersListOnlyTheOwnersDueItemsAndOverdueIsFlagged(): void
    {
        $this->insert('herd_health_events', ['organization_id' => $this->org->id, 'farm_id' => $this->farm['a'], 'event_type' => 'deworming', 'title' => 'Dehelmintizacija stada', 'performed_at' => now()->subMonths(3), 'next_due_at' => now()->subDay()->toDateString(), 'owner_visible' => true]);
        $this->insert('herd_health_events', ['organization_id' => $this->org->id, 'farm_id' => $this->farm['a2'], 'event_type' => 'deworming', 'title' => 'Tudja', 'performed_at' => now(), 'next_due_at' => now()->addDays(2)->toDateString(), 'owner_visible' => true]);
        $tag = $this->earTag('a', $this->org, 'BA-9');
        $this->insert('reproductive_events', ['organization_id' => $this->org->id, 'farm_id' => $this->farm['a'], 'herd_animal_id' => $tag, 'event_type' => 'insemination', 'event_date' => now()->subDays(270)->toDateString(), 'expected_calving_date' => now()->addDays(10)->toDateString(), 'owner_visible' => true]);

        $res = $this->getJson('/api/portal/reminders', $this->bearer($this->ownerA))->assertOk();

        $this->assertEqualsCanonicalizing(['herd_deworming', 'expected_calving'], collect($res->json('data'))->pluck('kind')->all());
        $this->assertTrue(collect($res->json('data'))->firstWhere('kind', 'herd_deworming')['overdue']);
        $this->assertFalse(collect($res->json('data'))->firstWhere('kind', 'expected_calving')['overdue']);
    }

    #[Test]
    public function onlyOwnerVisibleReadyDocumentsOfTheOwnerAreListedAndDownloadable(): void
    {
        $doc = fn (Owner $o, string $vis, string $name) => $this->insert('documents', [
            'organization_id' => $o->organization_id, 'owner_id' => $o->id, 'type' => 'report', 'filename' => $name, 'original_filename' => $name,
            'mime_type' => 'application/pdf', 'file_size' => 3, 'storage_disk' => 'local', 'storage_path' => 'docs/'.$name, 'checksum' => 'x', 'visibility' => $vis, 'status' => 'ready',
        ]);
        $mine = $doc($this->ownerA, 'owner', 'moj.pdf');
        $doc($this->ownerA, 'private', 'interni.pdf');
        $foreign = $doc($this->ownerA2, 'owner', 'tudji.pdf');
        Storage::disk('local')->put('docs/moj.pdf', 'pdf');
        $h = $this->bearer($this->ownerA);

        $this->assertSame(['moj.pdf'], collect($this->getJson('/api/portal/documents', $h)->assertOk()->json('data'))->pluck('name')->all());
        $this->get('/api/portal/documents/'.$mine.'/download', $h)->assertOk();
        $this->getJson('/api/portal/documents/'.$foreign.'/download', $h)->assertNotFound();
    }

    #[Test]
    public function pushDevicesAreRefusedWhenDisabledAndStoredPerOwnerWhenEnabled(): void
    {
        $token = str_repeat('t', 40);
        $this->postJson('/api/portal/devices', ['token' => $token, 'platform' => 'android'], $this->bearer($this->ownerA))->assertNotFound();

        config(['push.enabled' => true]);
        $this->postJson('/api/portal/devices', ['token' => $token, 'platform' => 'android'], $this->bearer($this->ownerA))->assertCreated();
        $this->postJson('/api/portal/devices', ['token' => $token, 'platform' => 'android'], $this->bearer($this->ownerA))->assertCreated();
        $this->assertSame(1, $this->asOwner(fn () => DB::table('owner_devices')->where('owner_id', $this->ownerA->id)->count()));

        // another owner's unregister does not remove it; the owner's own does
        $this->deleteJson('/api/portal/devices', ['token' => $token], $this->bearer($this->ownerA2))->assertNoContent();
        $this->assertSame(1, $this->asOwner(fn () => DB::table('owner_devices')->count()));
        $this->deleteJson('/api/portal/devices', ['token' => $token], $this->bearer($this->ownerA))->assertNoContent();
        $this->assertSame(0, $this->asOwner(fn () => DB::table('owner_devices')->count()));
    }

    #[Test]
    public function pushIsSentOnlyWhenEnabledAndTheOwnerHasNotOptedOut(): void
    {
        $sent = [];
        $this->app->instance(PushSender::class, new class($sent) implements PushSender
        {
            /** @param array<int, mixed> $sent */
            public function __construct(public array &$sent) {}

            public function send(string $token, string $platform, string $title, string $body, array $data = []): void
            {
                $this->sent[] = compact('platform', 'title', 'data');
            }
        });
        config(['push.enabled' => true]);

        $make = function (Owner $owner, string $code) {
            $this->asOwner(function () use ($owner, $code) {
                DB::table('owner_devices')->insert(['organization_id' => $owner->organization_id, 'owner_id' => $owner->id, 'platform' => 'ios', 'token' => encrypt('tok'.$owner->id), 'token_hash' => hash('sha256', 'tok'.$owner->id.$code), 'created_at' => now(), 'updated_at' => now()]);
                LabSample::create(['organization_id' => $owner->organization_id, 'owner_id' => $owner->id, 'farm_id' => $this->farm['a'], 'sample_code' => $code, 'sample_type' => 'krv', 'collected_at' => now(), 'status' => 'completed', 'released_to_owner' => true]);
            });
        };

        $make($this->ownerA, 'P-1');
        $this->assertCount(1, $sent);
        $this->assertSame(['sample_id', 'sample_code'], array_keys($sent[0]['data']));

        $this->asOwner(fn () => $this->ownerA2->forceFill(['preferences' => ['notify_push' => false]])->save());
        $make($this->ownerA2, 'P-2');
        $this->assertCount(1, $sent, 'an opted-out owner gets the in-app notice but no push');
        $this->assertSame(1, $this->asOwner(fn () => Notification::query()->where('notifiable_id', $this->ownerA2->id)->count()));
    }
}
