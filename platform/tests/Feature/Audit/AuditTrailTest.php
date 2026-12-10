<?php

namespace Tests\Feature\Audit;

use App\Http\Middleware\EnsureOrganizationAccess;
use App\Http\Middleware\EnsureTenantContext;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Audit\ReadAuditAggregator;
use App\Support\Tenancy\TenantContext;
use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\TestCase;

/** A-03 (AUDIT S8): the audit trail is written, append-only and free of PII/plaintext secrets. */
class AuditTrailTest extends TestCase
{
    use UsesRlsRole;

    private Organization $org;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = Organization::factory()->create();
        $this->user = User::factory()->create();
        DB::table('user_organizations')->insert(['user_id' => $this->user->id, 'organization_id' => $this->org->id, 'is_default' => true, 'joined_at' => now()]);
    }

    private function rows(string $event): array
    {
        return DB::table('audit_logs')->where('event_type', $event)->get()->all();
    }

    #[Test]
    public function creatingAPatientRecordWritesAnAuditRowWithFieldNamesOnly(): void
    {
        app(TenantContext::class)->setTenant($this->org);
        $this->actingAs($this->user);

        $owner = Owner::create(['first_name' => 'Zoran', 'last_name' => 'Tajni', 'phone' => '+38761111222', 'email' => 'zoran@example.test']);

        $rows = $this->rows('owners.created');
        $this->assertCount(1, $rows);
        $this->assertSame($this->org->id, (int) $rows[0]->organization_id);
        $this->assertSame($owner->id, (int) $rows[0]->entity_id);
        $this->assertSame($this->user->id, (int) $rows[0]->user_id);

        $json = json_encode($rows[0]);
        foreach (['Zoran', 'Tajni', '38761111222', 'zoran@example.test'] as $secret) {
            $this->assertStringNotContainsString($secret, $json, 'values must never be copied into the audit trail');
        }
        $this->assertStringContainsString('first_name', (string) $rows[0]->metadata);
    }

    #[Test]
    public function updatesRecordOnlyChangedFieldNames(): void
    {
        app(TenantContext::class)->setTenant($this->org);
        $owner = Owner::create(['first_name' => 'A', 'last_name' => 'B']);

        $owner->update(['last_name' => 'Novo prezime']);
        $owner->update(['last_name' => 'Novo prezime']); // no change: no row

        $rows = $this->rows('owners.updated');
        $this->assertCount(1, $rows);
        $this->assertStringContainsString('last_name', (string) $rows[0]->metadata);
        $this->assertStringNotContainsString('Novo prezime', (string) $rows[0]->metadata);
    }

    #[Test]
    public function readingRecordsIsAggregatedPerRequestAndNeedsAnAuthenticatedUser(): void
    {
        app(TenantContext::class)->setTenant($this->org);
        $a = Owner::create(['first_name' => 'A', 'last_name' => 'A']);
        $b = Owner::create(['first_name' => 'B', 'last_name' => 'B']);
        $aggregator = app(ReadAuditAggregator::class);

        Owner::query()->get(); // guest: not audited
        $aggregator->flush();
        $this->assertCount(0, $this->rows('owners.read'));

        $this->actingAs($this->user);
        Owner::query()->get();
        $aggregator->flush();

        $rows = $this->rows('owners.read');
        $this->assertCount(1, $rows, 'one row per entity type per request, not per record');
        $meta = json_decode($rows[0]->metadata, true);
        $this->assertSame(2, $meta['count']);
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $meta['ids']);
    }

    #[Test]
    public function httpReadOfAPatientFileIsAudited(): void
    {
        app(TenantContext::class)->setTenant($this->org);
        $owner = Owner::create(['first_name' => 'A', 'last_name' => 'A']);
        app(TenantContext::class)->clearDatabaseContext();

        Route::middleware(['web', 'auth', EnsureTenantContext::class, EnsureOrganizationAccess::class])
            ->get('/_test/owners/{id}', fn (int $id) => response()->json(['name' => Owner::query()->findOrFail($id)->first_name]));

        $this->actingAs($this->user)->getJson('/_test/owners/'.$owner->id)->assertOk();

        $rows = $this->rows('owners.read');
        $this->assertCount(1, $rows);
        $this->assertSame($owner->id, (int) $rows[0]->entity_id);
        $this->assertSame($this->user->id, (int) $rows[0]->user_id);
    }

    #[Test]
    public function metadataIsScrubbedOfSecretsAndPersonalData(): void
    {
        app(AuditLogger::class)->record('test.event', null, [
            'anamnesis' => 'pas povraca', 'symptom_text' => 'x', 'api_token' => 'abc', 'email' => 'a@b.test',
            'otp_code' => '123456', 'signed_url' => 'https://x?sig=1', 'lat' => 43.8, 'status' => 'signed',
            'nested' => ['password' => 'p', 'ok' => 'fine'],
        ], organizationId: $this->org->id);

        $meta = json_decode($this->rows('test.event')[0]->metadata, true);
        foreach (['anamnesis', 'symptom_text', 'api_token', 'email', 'otp_code', 'signed_url', 'lat'] as $key) {
            $this->assertSame('[redacted]', $meta[$key], $key);
        }
        $this->assertSame('signed', $meta['status']);
        $this->assertSame('[redacted]', $meta['nested']['password']);
        $this->assertSame('fine', $meta['nested']['ok']);
    }

    #[Test]
    public function failedLoginIsAuditedWithoutThePlainEmail(): void
    {
        Event::dispatch(new Failed('web', null, ['email' => 'napadac@example.test', 'password' => 'x']));

        $rows = $this->rows('auth.login_failed');
        $this->assertCount(1, $rows);
        $this->assertStringNotContainsString('napadac', json_encode($rows[0]));
        $this->assertNull($rows[0]->organization_id);
    }

    #[Test]
    public function foreignOrganizationAccessAttemptIsAudited(): void
    {
        $other = Organization::factory()->create();
        Route::middleware(['web', 'auth', EnsureTenantContext::class, EnsureOrganizationAccess::class])->get('/_test/ping', fn () => 'ok');

        $this->actingAs($this->user)->withHeader('X-Organization-ID', (string) $other->id)->getJson('/_test/ping')->assertNotFound();

        $rows = $this->rows('tenant.access_denied');
        $this->assertCount(1, $rows);
        $this->assertSame($this->user->id, (int) $rows[0]->user_id);
    }

    #[Test]
    public function auditLogsCannotBeUpdatedDeletedOrTruncatedEvenByTheOwner(): void
    {
        app(AuditLogger::class)->record('test.immutable', null, [], organizationId: $this->org->id);

        foreach ([
            fn () => DB::table('audit_logs')->update(['event_type' => 'tampered']),
            fn () => DB::table('audit_logs')->delete(),
            fn () => DB::statement('TRUNCATE audit_logs'),
        ] as $mutation) {
            try {
                DB::transaction($mutation);
                $this->fail('audit_logs mutation must be rejected');
            } catch (\Throwable $e) {
                $this->assertStringContainsString('append-only', $e->getMessage());
            }
        }
        $this->assertCount(1, $this->rows('test.immutable'));
    }

    #[Test]
    public function runtimeRoleLacksPrivilegesToMutateAuditLogs(): void
    {
        $this->actAsAppRole();

        $mutating = DB::selectOne("select has_table_privilege('audit_logs','UPDATE') or has_table_privilege('audit_logs','DELETE') or has_table_privilege('audit_logs','TRUNCATE') as p")->p;

        $this->assertFalse($mutating);
    }

    #[Test]
    public function auditRowsAreTenantIsolatedForReadingButPlatformEventsCanBeWritten(): void
    {
        $other = Organization::factory()->create();
        app(AuditLogger::class)->record('test.scoped', null, [], organizationId: $this->org->id);
        app(AuditLogger::class)->record('test.scoped', null, [], organizationId: $other->id);
        $this->actAsAppRole();

        $this->setDbContext($this->org->id, $this->user->id);
        $this->assertSame([$this->org->id], DB::table('audit_logs')->where('event_type', 'test.scoped')->pluck('organization_id')->map(fn ($v) => (int) $v)->all());

        $this->setDbContext(null);
        $this->assertSame(0, DB::table('audit_logs')->count());
        app(AuditLogger::class)->record('platform.test', null, [], organizationId: null, entityType: 'platform');
    }
}
