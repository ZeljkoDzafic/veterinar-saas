<?php

namespace App\Filament\Practice\Pages;

use App\Domain\Billing\Plans\EntitlementService;
use App\Domain\Billing\SubscriptionPayments\Gateway\PaymentGatewayException;
use App\Domain\Billing\SubscriptionPayments\Gateway\PaymentGatewayManager;
use App\Domain\Billing\SubscriptionPayments\SubscriptionPayments;
use App\Domain\Clinical\Ai\AiUsageMeter;
use App\Domain\Clinical\Ai\NoteDraftService;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/**
 * D-01: plan ambulante, limiti i trenutna potrošnja (samo čitanje; plan dodjeljuje administrator platforme) i prekidač
 * AI nacrta bilješke za ambulantu (E-04). Org admin. Plan se ovdje ne mijenja i ne prikazuju se cijene (nisu definisane).
 */
class PlanAndUsage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static string|\UnitEnum|null $navigationGroup = 'Dokumenti i komunikacija';

    protected static ?int $navigationSort = 92;

    protected string $view = 'filament.practice.pages.plan-and-usage';

    protected static ?string $slug = 'plan';

    public static function getNavigationLabel(): string
    {
        return __('plans.nav');
    }

    public function getTitle(): string
    {
        return __('plans.title');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();
        $organizationId = app(TenantContext::class)->getTenantId();

        return $user instanceof User && $organizationId !== null
            && $user->hasRoleInOrganization('org_admin', (int) $organizationId);
    }

    /**
     * Planovi koje ambulanta moze platiti aktivnim driverom (PAYMENTS_DRIVER): samo oni sa izvorom cijene; bez aktivnog drivera lista je prazna (fail-closed).
     *
     * @return array<string, string>
     */
    public function payablePlans(): array
    {
        if (app(PaymentGatewayManager::class)->active() === null) {
            return [];
        }

        $plans = [];

        foreach (array_keys((array) config('pricing.plans')) as $code) {
            try {
                [$minor, $currency] = app(SubscriptionPayments::class)->amountFor((string) $code);
            } catch (PaymentGatewayException) {
                continue;
            }

            $plans[(string) $code] = __('plans.names.'.$code).' ('.number_format($minor / 100, 2, ',', '.').' '.$currency.')';
        }

        return $plans;
    }

    /** @return array<string, mixed> */
    public function summary(): array
    {
        return app(EntitlementService::class)->summary($this->organizationId());
    }

    /** @return array{platform_on: bool, in_plan: bool, enabled: bool, today: array<string, int>, daily_limit: int, month: array<string, mixed>} */
    public function ai(): array
    {
        $id = $this->organizationId();
        $service = app(NoteDraftService::class);
        $meter = app(AiUsageMeter::class);

        return [
            'platform_on' => $service->enabled(),
            'in_plan' => app(EntitlementService::class)->can($id, 'ai_note_draft'),
            'enabled' => NoteDraftService::practiceOptedIn($id),
            'today' => $meter->today($id),
            'daily_limit' => $meter->dailyLimit(),
            'month' => $meter->month($id),
        ];
    }

    public function toggleAi(): void
    {
        $id = $this->organizationId();
        $ai = $this->ai();
        abort_unless($ai['platform_on'] && $ai['in_plan'], 403);

        $organization = Organization::query()->findOrFail($id);
        app(NoteDraftService::class)->setPracticeOptIn($organization, ! $ai['enabled'], auth()->id());
        Notification::make()->success()->title(__('plans.ai.saved'))->send();
    }

    private function organizationId(): int
    {
        $id = app(TenantContext::class)->getTenantId();
        abort_if($id === null, 403);

        return (int) $id;
    }
}
