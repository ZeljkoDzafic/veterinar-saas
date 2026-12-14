<?php

namespace App\Jobs;

use App\Jobs\Middleware\InTenantContext;
use App\Models\Invoice;
use App\Services\FiscalizationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

/**
 * Fiscalizes one issued invoice (AUDIT N13, B-01). Fail-closed by design: with no jurisdiction
 * enabled (the default, every adapter is NEPOTVRĐEN until a certified sandbox exists) the job
 * does nothing except fail loudly once; it never retries into a disabled jurisdiction, never
 * invents a fiscal number and never touches the invoice. Runs under the RLS context of the
 * invoice's organization. Logs the invoice id only (no buyer, no line items). Only `rs` (Republika Srpska, OFS outbox) can ever be enabled.
 */
class FiscalizeInvoice implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public function __construct(public int|string $invoiceId, public int|string $organizationId)
    {
        $this->afterCommit();
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [new InTenantContext($this->organizationId)];
    }

    public function handle(FiscalizationService $fiscalization): void
    {
        $invoice = Invoice::query()->find($this->invoiceId);

        // Gone, or already fiscalized (idempotent: never fiscalize twice).
        if ($invoice === null || $invoice->fiscal_number !== null) {
            return;
        }

        // Jurisdikcija je iz ORGANIZACIJE fakture; FiscalizationService baca izuzetak (fail-closed) dok nije ukljucena i integrisana.
        $jurisdiction = (string) ($invoice->fiscalization_jurisdiction ?? $invoice->organization?->fiscalization_jurisdiction);
        if (! self::isEnabled($jurisdiction)) {
            $this->fail(new \RuntimeException("Fiscalization is disabled for jurisdiction: {$jurisdiction}"));

            return;
        }

        $fiscalization->fiscalize($invoice);
    }

    /** Samo integrisana (`rs` = Republika Srpska, OFS) i izricito ukljucena jurisdikcija; sve ostalo je isključeno. */
    public static function isEnabled(?string $jurisdiction = null): bool
    {
        $key = (string) ($jurisdiction ?? config('fiscalization.default'));

        return (bool) config("fiscalization.jurisdictions.{$key}.integrated", false) && (bool) config("fiscalization.jurisdictions.{$key}.enabled", false);
    }

    public function failed(\Throwable $e): void
    {
        Log::warning('Invoice was not fiscalized', ['invoice_id' => $this->invoiceId, 'reason' => $e::class]);
    }
}
