<?php

namespace Tests\Feature\Api;

use App\Domain\Integration\ApiKeyService;
use App\Models\ApiKey;
use App\Models\AuditLog;
use App\Models\Organization;
use App\Support\Privacy\OrganizationRunner;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

class ApiKeyTest extends TestCase
{
    use PortFixtures;

    private Organization $orgA;

    private Organization $orgB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->orgA = $this->makeOrg('A');
        $this->orgB = $this->makeOrg('B');
    }

    private function service(): ApiKeyService
    {
        return app(ApiKeyService::class);
    }

    /** @return array{key: ApiKey, secret: string} */
    private function issue(Organization $org, array $scopes = [ApiKeyService::SCOPE_APPOINTMENTS], int $days = 90, int $rate = 60): array
    {
        return $this->service()->issue($org->id, 'Integracija', $scopes, null, $days, $rate);
    }

    private function apiGet(string $uri, string $secret)
    {
        return $this->withHeaders(['Authorization' => 'Bearer '.$secret])->getJson($uri);
    }

    #[Test]
    public function secretIsShownOnceAndOnlyTheHashIsStoredAndAuditedWithoutIt(): void
    {
        $issued = $this->issue($this->orgA);
        $secretPart = substr($issued['secret'], strrpos($issued['secret'], '.') + 1);

        $this->assertStringStartsWith('mvk.'.$this->orgA->id.'.'.$issued['key']->id.'.', $issued['secret']);
        $row = \DB::table('api_keys')->first();
        $this->assertSame(hash('sha256', $secretPart), $row->key_hash);
        $this->assertStringNotContainsString($secretPart, json_encode($row));
        $this->assertArrayNotHasKey('key_hash', $issued['key']->toArray());

        $audit = AuditLog::query()->where('event_type', 'api_key.created')->firstOrFail();
        $this->assertStringNotContainsString($secretPart, json_encode($audit->toArray()));
        $this->assertSame(substr($secretPart, 0, 8), $audit->metadata['prefix']);
    }

    #[Test]
    public function validKeyReadsOnlyItsOwnPracticeAndAppointmentsWithoutPersonalOrClinicalData(): void
    {
        $ownerA = $this->makeOwner($this->orgA, 'ana@example.test');
        $animalA = $this->makeAnimal($this->orgA, $ownerA);
        $ownerB = $this->makeOwner($this->orgB, 'boris@example.test', 'Boris');
        $animalB = $this->makeAnimal($this->orgB, $ownerB, 'Bela');
        $apptA = $this->makeAppointment($this->orgA, $ownerA, $animalA, 'confirmed', now()->addDay());
        $apptA->forceFill(['reason' => 'tajni razlog posjete'])->save();
        $this->makeAppointment($this->orgB, $ownerB, $animalB, 'confirmed', now()->addDay());

        $keyA = $this->issue($this->orgA, [ApiKeyService::SCOPE_APPOINTMENTS, ApiKeyService::SCOPE_PRACTICE]);

        $response = $this->apiGet('/api/integration/appointments', $keyA['secret'])->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame($apptA->id, $response->json('data.0.id'));
        $this->assertStringNotContainsString('tajni razlog', $response->getContent());
        $this->assertStringNotContainsString('example.test', $response->getContent());

        $this->apiGet('/api/integration/practice', $keyA['secret'])->assertOk()->assertJsonPath('data.id', $this->orgA->id);
    }

    #[Test]
    public function tenantHeaderCannotRedirectAKeyToAnotherPractice(): void
    {
        $ownerB = $this->makeOwner($this->orgB, 'boris@example.test', 'Boris');
        $this->makeAppointment($this->orgB, $ownerB, $this->makeAnimal($this->orgB, $ownerB), 'confirmed', now()->addDay());
        $keyA = $this->issue($this->orgA);

        $this->withHeaders(['Authorization' => 'Bearer '.$keyA['secret'], 'X-Organization-ID' => (string) $this->orgB->id])
            ->getJson('/api/integration/appointments')->assertOk()->assertJsonCount(0, 'data');
    }

    #[Test]
    public function keyOfAnotherPracticeCannotBeUsedWithForgedOrganizationIdInTheKey(): void
    {
        $keyA = $this->issue($this->orgA);
        $forged = preg_replace('/^mvk\.\d+\./', 'mvk.'.$this->orgB->id.'.', $keyA['secret']);

        $this->apiGet('/api/integration/appointments', $forged)->assertUnauthorized();
    }

    #[Test]
    public function everyFailureIsTheSame401AndScopeIsEnforced(): void
    {
        $key = $this->issue($this->orgA, [ApiKeyService::SCOPE_APPOINTMENTS]);
        $secretPart = substr($key['secret'], strrpos($key['secret'], '.') + 1);
        $wrongSecret = 'mvk.'.$this->orgA->id.'.'.$key['key']->id.'.'.str_repeat('a', 48);
        $unknownId = 'mvk.'.$this->orgA->id.'.99999.'.$secretPart;

        $bodies = [];
        foreach ([$wrongSecret, $unknownId, 'neispravan', ''] as $bad) {
            $r = $bad === '' ? $this->getJson('/api/integration/appointments') : $this->apiGet('/api/integration/appointments', $bad);
            $r->assertUnauthorized();
            $bodies[] = $r->getContent();
        }
        $this->assertCount(1, array_unique($bodies));

        $this->apiGet('/api/integration/practice', $key['secret'])->assertForbidden();
        $this->apiGet('/api/integration/appointments', $key['secret'])->assertOk();
    }

    #[Test]
    public function expiredAndRevokedKeysAreRejected(): void
    {
        $key = $this->issue($this->orgA, [ApiKeyService::SCOPE_APPOINTMENTS], 5);
        $this->apiGet('/api/integration/appointments', $key['secret'])->assertOk();

        $this->travel(6)->days();
        $this->apiGet('/api/integration/appointments', $key['secret'])->assertUnauthorized();
        $this->travelBack();

        $other = $this->issue($this->orgA);
        $this->service()->revoke($other['key']);
        $this->apiGet('/api/integration/appointments', $other['secret'])->assertUnauthorized();
        $this->assertTrue(AuditLog::query()->where('event_type', 'api_key.revoked')->exists());
    }

    #[Test]
    public function lifetimeIsCappedAndScopesAreAClosedList(): void
    {
        $key = $this->issue($this->orgA, [ApiKeyService::SCOPE_APPOINTMENTS], 9999);
        $this->assertTrue($key['key']->expires_at->lessThanOrEqualTo(now()->addDays(ApiKeyService::MAX_LIFETIME_DAYS)->addMinute()));

        foreach ([[], ['admin:all'], ['appointments:read', 'owners:write']] as $scopes) {
            try {
                $this->service()->issue($this->orgA->id, 'x', $scopes);
                $this->fail('Nepoznata dozvola mora biti odbijena.');
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    #[Test]
    public function rotationIssuesANewKeyAndKeepsTheOldOneOnlyForTheGracePeriod(): void
    {
        $old = $this->issue($this->orgA);
        $new = $this->service()->rotate($old['key']);

        $this->assertSame($old['key']->id, $new['key']->rotated_from_id);
        $this->assertSame($old['key']->scopes, $new['key']->scopes);
        $this->apiGet('/api/integration/appointments', $old['secret'])->assertOk();
        $this->apiGet('/api/integration/appointments', $new['secret'])->assertOk();

        $this->travel(ApiKeyService::ROTATION_GRACE_HOURS + 1)->hours();
        $this->apiGet('/api/integration/appointments', $old['secret'])->assertUnauthorized();
        $this->apiGet('/api/integration/appointments', $new['secret'])->assertOk();
        $this->assertTrue(AuditLog::query()->where('event_type', 'api_key.rotated')->exists());
    }

    #[Test]
    public function rateLimitIsPerKey(): void
    {
        $limited = $this->issue($this->orgA, [ApiKeyService::SCOPE_APPOINTMENTS], 90, 2);
        $other = $this->issue($this->orgA, [ApiKeyService::SCOPE_APPOINTMENTS], 90, 2);
        RateLimiter::clear('api-key:'.$limited['key']->id);

        $this->apiGet('/api/integration/appointments', $limited['secret'])->assertOk();
        $this->apiGet('/api/integration/appointments', $limited['secret'])->assertOk();
        $this->apiGet('/api/integration/appointments', $limited['secret'])->assertStatus(429)->assertHeader('Retry-After');
        $this->apiGet('/api/integration/appointments', $other['secret'])->assertOk();
    }

    #[Test]
    public function tenantBCannotSeeKeysOfTenantA(): void
    {
        $this->issue($this->orgA);
        $seen = app(OrganizationRunner::class)->run($this->orgB->id, fn () => ApiKey::query()->withoutGlobalScope(TenantScope::class)->where('organization_id', $this->orgB->id)->count());

        $this->assertSame(0, $seen);
    }
}
