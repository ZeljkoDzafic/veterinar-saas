<?php

namespace App\Filament\Support;

use App\Domain\Billing\DepositsPackagesFeature;
use App\Support\Authorization\PanelAccess;
use App\Support\Tenancy\TenantContext;

/**
 * E-02: resursi depozita i paketa postoje u panelu samo kad je zastavica `deposits_packages` uključena za ambulantu
 * (i plan to dozvoljava), i samo za uloge koje smiju naplatu (`payment.process`: org_admin, manager, reception).
 */
trait DepositsPackagesAccess
{
    public static function featureEnabled(): bool
    {
        return app(DepositsPackagesFeature::class)->enabledFor(app(TenantContext::class)->getTenantId());
    }

    public static function canViewAny(): bool
    {
        return self::featureEnabled() && PanelAccess::allows('payment.process');
    }

    public static function shouldRegisterNavigation(): bool
    {
        return self::canViewAny();
    }
}
