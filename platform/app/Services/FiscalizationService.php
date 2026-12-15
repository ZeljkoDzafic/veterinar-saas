<?php

namespace App\Services;

use App\Domain\Billing\Fiscalization\FiscalJurisdiction;
use App\Domain\Billing\Fiscalization\FiscalJurisdictionResolver;
use App\Domain\Billing\Fiscalization\Ofs\FiscalOutboxService;
use App\Domain\Billing\Fiscalization\Ofs\FiscalRouting;
use App\Domain\Billing\Fiscalization\UnsupportedFiscalJurisdictionException;
use App\Models\FiscalSetting;
use App\Models\Invoice;
use App\Models\Organization;
use RuntimeException;

/**
 * Ulaz za fiskalizaciju fakture. Ranije je ovdje bio skup adaptera sa izmisljenim protokolima (FBiH, RS, Srbija, MK), podrazumijevanim endpointima i
 * zapisima koji su cuvali ime vlasnika, adresu i cio zahtjev; to je uklonjeno. Sada je JEDINA integracija OFS (Republika Srpska) kroz transakcioni outbox
 * (App\Domain\Billing\Fiscalization\Ofs), a sve ostalo je FAIL-CLOSED: jurisdikcija se uzima iz organizacije fakture, nikad globalno, i bez aktivnih
 * postavki, platformskog prekidaca i integrisane jurisdikcije baca se izuzetak prije ikakvog upisa ili mreznog poziva.
 */
class FiscalizationService
{
    public function __construct(
        private readonly FiscalJurisdictionResolver $resolver = new FiscalJurisdictionResolver,
    ) {}

    /**
     * Stavlja fiskalizaciju racuna u outbox (HTTP ide kroz posao `fiscal:process`/ProcessFiscalOutbox). Vraca podatke o redu, nikad zahtjev.
     *
     * @return array{queued: true, outbox_id: int|string, request_id: string}
     *
     * @throws RuntimeException kad fiskalizacija nije uključena za jurisdikciju organizacije
     */
    public function fiscalize(Invoice $invoice): array
    {
        $routing = app(FiscalRouting::class);
        $setting = $this->enabledSetting($invoice, $routing);
        $outbox = app(FiscalOutboxService::class);
        $entry = $outbox->enqueueSale($invoice, $setting);
        $outbox->dispatch($entry);

        return ['queued' => true, 'outbox_id' => $entry->id, 'request_id' => $entry->request_id];
    }

    /**
     * Refundacija racuna koji je fiskalizovan (poziva se na broj FISKALNOG racuna, ne na nas broj fakture).
     *
     * @return array{queued: true, outbox_id: int|string, request_id: string}
     *
     * @throws RuntimeException
     */
    public function refund(Invoice $invoice): array
    {
        $setting = $this->enabledSetting($invoice, app(FiscalRouting::class));
        $outbox = app(FiscalOutboxService::class);
        $entry = $outbox->enqueueRefund($invoice, $setting);
        $outbox->dispatch($entry);

        return ['queued' => true, 'outbox_id' => $entry->id, 'request_id' => $entry->request_id];
    }

    private function enabledSetting(Invoice $invoice, FiscalRouting $routing): FiscalSetting
    {
        $organization = $invoice->organization ?? Organization::query()->find($invoice->organization_id);

        try {
            $jurisdiction = $organization instanceof Organization ? $this->resolver->resolve($organization) : null;
        } catch (UnsupportedFiscalJurisdictionException) {
            $jurisdiction = null;
        }

        if ($jurisdiction !== FiscalJurisdiction::BosniaSrpska || ! FiscalRouting::globallyEnabled()) {
            throw new RuntimeException('Fiscalization is disabled for jurisdiction: '.($jurisdiction?->storedKey() ?? 'unknown'));
        }

        return $routing->settingFor($invoice)
            ?? throw new RuntimeException('Fiscalization is disabled for jurisdiction: '.$jurisdiction->storedKey());
    }
}
