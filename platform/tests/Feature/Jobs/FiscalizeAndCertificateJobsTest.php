<?php

namespace Tests\Feature\Jobs;

use App\Jobs\FiscalizeInvoice;
use App\Jobs\GenerateCertificatePdf;
use App\Jobs\Middleware\InTenantContext;
use App\Models\Invoice;
use App\Models\VaccinationCertificate;
use App\Services\FiscalizationService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/** N13: the two jobs that used to be referenced but did not exist. Both run under the app role. */
class FiscalizeAndCertificateJobsTest extends TestCase
{
    use PortFixtures;
    use UsesRlsRole;

    private int $orgId;

    private int $invoiceId;

    private int $certificateId;

    protected function setUp(): void
    {
        parent::setUp();

        $org = $this->makeOrg('Jobovi');
        $owner = $this->makeOwner($org, 'job@example.test');
        $animal = $this->makeAnimal($org, $owner);
        $user = $this->makeUser('job-user@example.test');
        $this->orgId = $org->id;

        $this->invoiceId = DB::table('invoices')->insertGetId([
            'organization_id' => $org->id, 'owner_id' => $owner->id, 'invoice_number' => 'INV-1', 'type' => 'standard', 'status' => 'issued',
            'issue_date' => '2026-12-10', 'due_date' => '2026-12-24', 'total' => 20, 'line_items' => json_encode([]),
            'fiscalization_jurisdiction' => 'fbi', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->certificateId = DB::table('vaccination_certificates')->insertGetId([
            'organization_id' => $org->id, 'animal_id' => $animal->id, 'owner_id' => $owner->id, 'certificate_number' => 'RB-2026-1',
            'certificate_type' => 'rabies', 'vaccinations_included' => json_encode([]), 'qr_code_hash' => 'abc',
            'data' => json_encode([
                'animal' => ['name' => 'Reks', 'species' => 'CANINE', 'microchip' => '123'],
                'owner' => ['name' => 'Ana Test', 'city' => 'Sarajevo'],
                'organization' => ['name' => 'Jobovi'],
                'vaccination' => ['vaccine' => 'Rabies', 'batch_number' => 'B1', 'administered_at' => '2026-12-01T10:00:00+00:00', 'next_due' => '2027-12-01'],
            ]),
            'issued_at' => now(), 'status' => 'valid', 'issued_by' => $user->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actAsAppRole();
        $this->setDbContext(null);
    }

    /** The queue worker wraps handle() in the job's middleware (tenant context); do the same here. */
    private function runThroughMiddleware(object $job, callable $handle): void
    {
        $middleware = $job->middleware()[0];
        $middleware->handle($job, fn () => $handle());
    }

    #[Test]
    public function fiscalizationStaysOffByDefaultAndTheJobFailsClosedWithoutTouchingTheInvoice(): void
    {
        Http::fake();
        Log::spy();
        $this->assertFalse(FiscalizeInvoice::isEnabled());

        $job = new FiscalizeInvoice($this->invoiceId, $this->orgId);
        $job->withFakeQueueInteractions();
        $this->runThroughMiddleware($job, fn () => $job->handle(app(FiscalizationService::class)));
        $job->assertFailed();

        Http::assertNothingSent();
        $row = $this->asOwner(fn () => DB::table('invoices')->where('id', $this->invoiceId)->first());
        $this->assertNull($row->fiscal_number);
        $this->assertNull($row->fiscalization_errors);
        $this->assertSame(0, $this->asOwner(fn () => DB::table('fiscalization_log')->count()));
    }

    #[Test]
    public function theJobRunsUnderTheInvoicesOrganizationAndRefusesWithoutOne(): void
    {
        // Through the queue middleware the RLS context is set from the organization id, so the app
        // role can load the invoice at all; a job without an organization is refused.
        $job = new FiscalizeInvoice($this->invoiceId, $this->orgId);
        $seen = app(TenantContext::class)->runAs($this->orgId, fn () => Invoice::query()->find($this->invoiceId));
        $this->assertNotNull($seen);

        $this->expectException(\InvalidArgumentException::class);
        $middleware = new InTenantContext(null);
        $middleware->handle($job, fn () => null);
    }

    #[Test]
    public function certificatePdfIsRenderedToThePrivateDiskAndRecorded(): void
    {
        Storage::fake('local');
        config(['filesystems.default' => 'local']);

        $job = new GenerateCertificatePdf($this->certificateId, $this->orgId);
        $this->runThroughMiddleware($job, fn () => $job->handle());

        $path = $this->asOwner(fn () => DB::table('vaccination_certificates')->where('id', $this->certificateId)->value('pdf_path'));
        $this->assertNotNull($path);
        $this->assertStringStartsWith("certificates/{$this->orgId}/", $path);
        $this->assertStringNotContainsString('RB-2026-1', $path, 'the certificate number is not part of the file name');
        Storage::disk('local')->assertExists($path);
        $this->assertStringStartsWith('%PDF', Storage::disk('local')->get($path));
    }

    #[Test]
    public function aRevokedCertificateIsNotRendered(): void
    {
        Storage::fake('local');
        config(['filesystems.default' => 'local']);
        $this->asOwner(fn () => DB::table('vaccination_certificates')->where('id', $this->certificateId)->update(['status' => 'revoked']));

        $job = new GenerateCertificatePdf($this->certificateId, $this->orgId);
        $this->runThroughMiddleware($job, fn () => $job->handle());

        $this->assertNull($this->asOwner(fn () => DB::table('vaccination_certificates')->where('id', $this->certificateId)->value('pdf_path')));
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    #[Test]
    public function certificateJobOfAnotherOrganizationSeesNothing(): void
    {
        Storage::fake('local');
        $other = $this->asOwner(fn () => $this->makeOrg('Drugi'));

        $job = new GenerateCertificatePdf($this->certificateId, $other->id);
        $this->runThroughMiddleware($job, fn () => $job->handle());

        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertNull(VaccinationCertificate::withoutGlobalScopes()->find($this->certificateId)?->pdf_path);
    }
}
