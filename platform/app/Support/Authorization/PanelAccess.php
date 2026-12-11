<?php

namespace App\Support\Authorization;

use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Gate;

/** Provjera Gate prava korisnika panela nad TEKUĆOM organizacijom (kontekst dolazi iz članstva). */
final class PanelAccess
{
    public static function allows(string $ability): bool
    {
        $user = auth()->user();
        $organization = app(TenantContext::class)->getTenant();

        return $user instanceof User && $organization instanceof Organization
            && Gate::forUser($user)->allows($ability, $organization);
    }

    /** Aktivni član tekuće organizacije (bilo koja uloga). */
    public static function isMember(): bool
    {
        $user = auth()->user();
        $organization = app(TenantContext::class)->getTenant();

        return $user instanceof User && $organization instanceof Organization && $user->belongsToOrganization($organization);
    }
}
