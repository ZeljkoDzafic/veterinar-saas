<?php

namespace App\Models\Concerns;

use App\Support\Tenancy\TenantScope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Fiskalni modeli nasljedjuju BaseModel (TenantScope + upis organization_id). Pozadinski tokovi (outbox, komande) rade organizaciju po organizaciju uz RLS kontekst
 * (RunsInOrganization) i traze eksplicitno uklanjanje Eloquent scope-a; RLS se time NE zaobilazi.
 */
trait FiscalTenantScope
{
    /**
     * @return Builder<static>
     */
    public static function withoutTenantScope(): Builder
    {
        return static::query()->withoutGlobalScope(TenantScope::class);
    }
}
