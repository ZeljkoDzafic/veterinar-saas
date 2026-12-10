<?php

namespace App\Http\Controllers\Public;

use App\Domain\Notifications\Marketing\MarketingConsentService;
use App\Http\Controllers\Controller;
use App\Models\MarketingConsent;
use App\Support\Privacy\OrganizationRunner;
use App\Support\Tenancy\TenantScope;
use Illuminate\Contracts\View\View;

/**
 * Odjava iz marketinške poruke jednim klikom. Potpisan link (ne ističe, mora raditi iz stare
 * poruke); GET samo prikazuje stranicu, a opoziv ima tek POST (skeneri e-pošte otvaraju linkove).
 */
class MarketingUnsubscribeController extends Controller
{
    public function __construct(
        private readonly OrganizationRunner $runner,
        private readonly MarketingConsentService $consents,
    ) {}

    public function show(int $organization, int $consent): View
    {
        $exists = $this->runner->run($organization, fn () => $this->find($organization, $consent) !== null);

        return $exists
            ? view('public.marketing.unsubscribe', ['organization' => $organization, 'consent' => $consent])
            : view('public.owner-request.invalid');
    }

    public function revoke(int $organization, int $consent): View
    {
        $revoked = $this->runner->run($organization, function () use ($organization, $consent): bool {
            $row = $this->find($organization, $consent);

            return $row !== null && $this->consents->revokeConsent($row, MarketingConsent::SOURCE_UNSUBSCRIBE);
        });

        return view('public.marketing.unsubscribed', ['already' => ! $revoked]);
    }

    private function find(int $organization, int $consent): ?MarketingConsent
    {
        return MarketingConsent::query()->withoutGlobalScope(TenantScope::class)
            ->where('organization_id', $organization)->whereKey($consent)->first();
    }
}
