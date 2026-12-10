<?php

namespace App\Jobs;

use App\Jobs\Middleware\InTenantContext;
use App\Models\VaccinationCertificate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Renders a vaccination certificate to PDF with the existing PDF tool (barryvdh/laravel-dompdf)
 * (AUDIT N13). The file lands on the PRIVATE default disk (never the public disk, never a stored
 * URL); it is only ever served through an authorized, signed response. Only a valid certificate
 * is rendered; a revoked/expired or data-less one is left alone (fail-closed). Remote resources
 * are disabled in dompdf, and the log carries the certificate id only.
 */
class GenerateCertificatePdf implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 2;

    public function __construct(public int|string $certificateId, public int|string $organizationId)
    {
        $this->afterCommit();
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [new InTenantContext($this->organizationId)];
    }

    public function handle(): void
    {
        $certificate = VaccinationCertificate::query()->find($this->certificateId);

        if ($certificate === null || $certificate->status !== 'valid' || empty($certificate->data)) {
            return;
        }

        $pdf = Pdf::setOptions(['isRemoteEnabled' => false, 'isPhpEnabled' => false])
            ->loadView('pdf.vaccination-certificate', ['certificate' => $certificate, 'data' => $certificate->data]);

        $path = "certificates/{$certificate->organization_id}/".hash('sha256', $certificate->certificate_number.config('app.key')).'.pdf';
        Storage::disk(config('filesystems.default', 'local'))->put($path, $pdf->output());

        $certificate->forceFill(['pdf_path' => $path])->save();
    }

    public function failed(\Throwable $e): void
    {
        Log::warning('Certificate PDF was not generated', ['certificate_id' => $this->certificateId, 'reason' => $e::class]);
    }
}
