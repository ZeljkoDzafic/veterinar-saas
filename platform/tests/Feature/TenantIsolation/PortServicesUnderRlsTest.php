<?php

namespace Tests\Feature\TenantIsolation;

use App\Domain\Consent\ConsentSharingService;
use App\Domain\Consent\SharedRecordReader;
use App\Domain\Documents\RetentionReport;
use App\Domain\Integration\ApiKeyService;
use App\Domain\Notifications\Marketing\MarketingConsentService;
use App\Domain\Privacy\OwnerAccountRequestService;
use App\Mail\OwnerRequestLinkMail;
use App\Models\MarketingConsent;
use App\Models\Organization;
use App\Models\Owner;
use App\Support\Privacy\OrganizationRunner;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/**
 * Prenesene funkcije moraju raditi i kad je aplikativna rola NOSUPERUSER/NOBYPASSRLS (RLS se zaista
 * primjenjuje). Seed ide kroz privilegovanu konekciju za migracije, kao u RlsTenantIsolationTest;
 * sve ostalo kroz aplikativnu rolu. Preskače se kad rola zaobilazi RLS. U toj konfiguraciji
 * TestCase radi `migrate:fresh` pred svaki test, pa čišćenje nije potrebno.
 */
class PortServicesUnderRlsTest extends TestCase
{
    use PortFixtures;

    private string $mig;

    protected function setUp(): void
    {
        parent::setUp();

        $row = DB::selectOne('select rolsuper, rolbypassrls from pg_roles where rolname = current_user');
        if ($row && (($row->rolsuper ?? false) || ($row->rolbypassrls ?? false))) {
            $this->markTestSkipped('Test traži NOSUPERUSER, NOBYPASSRLS aplikativnu rolu (DB_USERNAME) uz DB_MIGRATION_* privilegovanu konekciju.');
        }

        $this->mig = (string) (config('database.migration_connection') ?: config('database.default'));
        Mail::fake();
    }

    private function seedOrg(string $name): int
    {
        $id = (int) DB::connection($this->mig)->table('organizations')->insertGetId([
            'name' => $name, 'slug' => strtolower($name).'-'.bin2hex(random_bytes(4)), 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $id;
    }

    #[Test]
    public function portedServicesWorkUnderForcedRowLevelSecurity(): void
    {
        $runner = app(OrganizationRunner::class);
        $a = $this->seedOrg('RlsA');
        $b = $this->seedOrg('RlsB');
        $email = 'rls-'.bin2hex(random_bytes(4)).'@example.test';

        $ownerA = $runner->run($a, fn () => Owner::forceCreate(['organization_id' => $a, 'first_name' => 'Ana', 'last_name' => 'T', 'email' => $email, 'is_active' => true]));
        $ownerB = $runner->run($b, fn () => Owner::forceCreate(['organization_id' => $b, 'first_name' => 'Ana', 'last_name' => 'T', 'email' => $email, 'is_active' => true]));
        $animalA = $runner->run($a, fn () => $this->makeAnimal(Organization::withoutGlobalScopes()->findOrFail($a), $ownerA, 'Reks', '2020-06-15'));

        // Bez konteksta RLS zaista skriva redove (dokaz da test ima smisla).
        $this->assertSame(0, Owner::query()->withoutGlobalScope(TenantScope::class)->count());

        // 1. Marketing pristanak: po ambulanti; B ne vidi pristanak A.
        $consent = $runner->run($a, fn () => app(MarketingConsentService::class)->grant($ownerA, MarketingConsent::PURPOSE_RECALL, MarketingConsent::SOURCE_PRACTICE));
        $this->assertSame(1, $runner->run($a, fn () => MarketingConsent::query()->withoutGlobalScope(TenantScope::class)->count()));
        $this->assertSame(0, $runner->run($b, fn () => MarketingConsent::query()->withoutGlobalScope(TenantScope::class)->count()));
        $this->assertNotNull($consent->id);

        // 2. API ključ + middleware: radi bez ručnog konteksta; tuđi ključ ne radi.
        $issued = $runner->run($a, fn () => app(ApiKeyService::class)->issue($a, 'Test', [ApiKeyService::SCOPE_PRACTICE]));
        $this->withHeaders(['Authorization' => 'Bearer '.$issued['secret']])->getJson('/api/integration/practice')->assertOk()->assertJsonPath('data.id', $a);
        $forged = preg_replace('/^mvk\.\d+\./', 'mvk.'.$b.'.', $issued['secret']);
        $this->withHeaders(['Authorization' => 'Bearer '.$forged])->getJson('/api/integration/practice')->assertUnauthorized();

        // 3. Dijeljenje kartona: grant u izvoru, čitanje u primaocu.
        $grants = $runner->run($a, fn () => app(ConsentSharingService::class)->grant($ownerA, $animalA, $b, ['vaccinations'], 'second_opinion'));
        $this->assertCount(1, $grants);
        $read = app(SharedRecordReader::class)->read($b, $a, $animalA->id, ['vaccinations']);
        $this->assertArrayHasKey('vaccinations', $read);
        $this->assertCount(1, app(ConsentSharingService::class)->sharedWith($b));

        // 4. Retention izvještaj vidi obje ambulante kroz vlastite kontekste.
        $ids = collect(app(RetentionReport::class)->rows())->pluck('organization_id')->all();
        $this->assertContains($a, $ids);
        $this->assertContains($b, $ids);

        // 5. Brisanje naloga: submit nalazi vlasnika u obje ambulante, grace, anonimizacija obje.
        $service = app(OwnerAccountRequestService::class);
        $service->submit($email, 'delete');
        Mail::assertQueued(OwnerRequestLinkMail::class);
        $url = null;
        Mail::assertQueued(OwnerRequestLinkMail::class, function (OwnerRequestLinkMail $m) use (&$url) {
            $url = $m->url;

            return true;
        });
        preg_match('#/vlasnik/zahtjev/([A-Za-z0-9]+)\?#', (string) $url, $m);
        $this->assertNotNull($service->confirm($m[1]));
        $this->travel(15)->days();
        $result = $service->processDue();
        $this->assertSame(1, $result['executed']);

        foreach ([$a, $b] as $org) {
            $anonymized = $runner->run($org, fn () => Owner::withTrashed()->withoutGlobalScope(TenantScope::class)->where('organization_id', $org)->whereNotNull('anonymized_at')->count());
            $this->assertSame(1, $anonymized, "Vlasnik u ambulanti {$org} mora biti anonimiziran.");
        }
    }
}
