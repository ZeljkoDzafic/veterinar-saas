<?php

namespace Tests\Feature\Documents;

use App\Domain\Documents\RetentionPolicyService;
use App\Domain\Documents\RetentionReport;
use App\Filament\Platform\Pages\RetentionOverview;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\OwnerAccountRequest;
use App\Models\User;
use App\Support\Tenancy\TenantScope;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

class RetentionTest extends TestCase
{
    use PortFixtures;

    private function document(Organization $org, ?Owner $owner = null): Document
    {
        return Document::forceCreate([
            'organization_id' => $org->id, 'owner_id' => $owner?->id, 'type' => 'report',
            'filename' => 'tajni-naziv.pdf', 'original_filename' => 'tajni-naziv.pdf', 'mime_type' => 'application/pdf',
            'file_size' => 10, 'storage_disk' => 'local', 'storage_path' => 'x/tajni-naziv.pdf', 'checksum' => str_repeat('a', 64),
            'status' => 'ready',
        ]);
    }

    private function service(): RetentionPolicyService
    {
        return app(RetentionPolicyService::class);
    }

    #[Test]
    public function withoutRetainUntilADocumentIsNeverEligible(): void
    {
        $doc = $this->document($this->makeOrg('A'));

        $this->assertFalse($this->service()->isEligibleForPhysicalRemoval($doc));
        $this->service()->markForDeletion($doc, 'zahtjev');
        $this->assertFalse($this->service()->isEligibleForPhysicalRemoval($doc->fresh()), 'Odsustvo roka ne smije značiti dozvolu.');
        $this->service()->markForDeletion($doc, 'zahtjev', CarbonImmutable::now()->addDays(5));
        $this->assertFalse($this->service()->isEligibleForPhysicalRemoval($doc->fresh()));
        $this->travel(6)->days();
        $this->assertTrue($this->service()->isEligibleForPhysicalRemoval($doc->fresh()));
    }

    #[Test]
    public function reviewIsADryRunByDefaultAndNeverDeletesEvenWithApply(): void
    {
        $org = $this->makeOrg('A');
        $doc = $this->document($org);
        $this->service()->markForDeletion($doc, 'istek', CarbonImmutable::now()->subDay());

        $this->artisan('documents:retention-review')->expectsOutputToContain('Dry-run: spremno za uklanjanje 1, zabilježeno 0')->assertSuccessful();
        $this->assertArrayNotHasKey('eligible_flagged_at', $doc->fresh()->metadata['retention']);
        $this->assertSame(0, AuditLog::query()->where('event_type', 'document.retention.eligible_flagged')->count());

        $this->artisan('documents:retention-review', ['--apply' => true])->expectsOutputToContain('zabilježeno 1')->assertSuccessful();
        $this->artisan('documents:retention-review', ['--apply' => true])->expectsOutputToContain('zabilježeno 0')->assertSuccessful();

        $fresh = Document::withTrashed()->withoutGlobalScope(TenantScope::class)->findOrFail($doc->id);
        $this->assertNotNull($fresh->metadata['retention']['eligible_flagged_at']);
        $this->assertNull($fresh->deleted_at, 'Retention nikad ne briše dokument.');
        $this->assertSame('ready', $fresh->status);
        $this->assertSame(1, AuditLog::query()->where('event_type', 'document.retention.eligible_flagged')->count());
        $this->assertStringNotContainsString('tajni-naziv', json_encode(AuditLog::query()->get()->toArray()));
    }

    #[Test]
    public function reportCountsPerPracticeWithoutFilenamesAndKeepsPracticesSeparate(): void
    {
        $orgA = $this->makeOrg('Ambulanta A');
        $orgB = $this->makeOrg('Ambulanta B');
        $a1 = $this->document($orgA);
        $this->document($orgA);
        $this->service()->markForDeletion($a1, 'x', CarbonImmutable::now()->subDay());
        $this->service()->markForDeletion($this->document($orgB), 'y', CarbonImmutable::now()->addDays(30));

        $rows = collect(app(RetentionReport::class)->rows())->keyBy('organization_id');

        $this->assertSame(1, $rows[$orgA->id]['marked']);
        $this->assertSame(1, $rows[$orgA->id]['eligible']);
        $this->assertSame(1, $rows[$orgB->id]['marked']);
        $this->assertSame(0, $rows[$orgB->id]['eligible']);
        $this->assertStringNotContainsString('tajni-naziv', json_encode($rows->all()));

        $this->artisan('documents:retention-report', ['--json' => true])->expectsOutputToContain('Ambulanta A')->assertSuccessful();
    }

    #[Test]
    public function accountDeletionAndRetentionDoNotConflict(): void
    {
        $org = $this->makeOrg('A');
        $owner = $this->makeOwner($org, 'ana@example.test');
        $doc = $this->document($org, $owner);
        $this->service()->markForDeletion($doc, 'x', CarbonImmutable::now()->subDay());

        $this->artisan('owners:process-account-requests')->assertSuccessful();
        $request = OwnerAccountRequest::forceCreate([
            'kind' => 'delete', 'email_hash' => str_repeat('b', 64), 'email_encrypted' => \Crypt::encryptString('ana@example.test'),
            'token_hash' => str_repeat('c', 64), 'status' => 'scheduled', 'requested_at' => now(), 'scheduled_for' => now()->subMinute(),
        ]);
        $this->artisan('owners:process-account-requests')->assertSuccessful();
        $this->assertSame('executed', $request->fresh()->status);
        $this->assertNotNull(Owner::withTrashed()->withoutGlobalScope(TenantScope::class)->find($owner->id)->anonymized_at);

        // Dokument i njegov retention zapis nisu dirnuti brisanjem naloga.
        $fresh = Document::withTrashed()->withoutGlobalScope(TenantScope::class)->findOrFail($doc->id);
        $this->assertNull($fresh->deleted_at);
        $this->assertSame('marked_for_deletion', $fresh->metadata['retention']['status']);
        $this->artisan('documents:retention-review')->expectsOutputToContain('spremno za uklanjanje 1')->assertSuccessful();
    }

    #[Test]
    public function overviewPageIsForPlatformAdminsOnly(): void
    {
        $user = $this->makeUser('admin@example.test');
        $this->actingAs($user);
        $this->assertFalse(RetentionOverview::canAccess());

        $roleId = DB::table('roles')->insertGetId(['key' => 'platform_admin', 'name' => 'Platform admin', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('user_roles')->insert(['user_id' => $user->id, 'organization_id' => null, 'role_id' => $roleId]);
        $this->assertTrue(RetentionOverview::canAccess());
        $this->assertInstanceOf(User::class, $user);
    }

    #[Test]
    public function schedulerUsesDryRunUnlessApplyIsEnabled(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($e) => str_contains($e->command, 'documents:retention-review'));

        $this->assertCount(1, $events);
        $this->assertStringNotContainsString('--apply', $events->first()->command);
        $this->assertFalse(config('retention.apply'));
    }
}
