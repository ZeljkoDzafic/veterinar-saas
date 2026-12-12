<?php

namespace App\Support\Authorization;

use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Korisnik čije su SVE uloge u tekućoj organizaciji `central_warehouse` (TD Aneks 3, 7.4) vidi samo
 * zalihe. Jedno mjesto istine za middleware (403 na putanji) i za bočni meni (stavke se ne prikazuju).
 */
class WarehouseOnlyRole
{
    public const ROLE = 'central_warehouse';

    public static function applies(?object $user, ?int $organizationId = null): bool
    {
        if (! $user instanceof User) {
            return false;
        }
        $organizationId ??= ($tenant = app(TenantContext::class)->getTenantId()) !== null ? (int) $tenant : null;
        if ($organizationId === null) {
            return false;
        }

        $keys = DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.user_id', $user->getKey())
            ->where('user_roles.organization_id', $organizationId)
            ->pluck('roles.key')
            ->all();

        return $keys !== [] && array_diff($keys, [self::ROLE]) === [];
    }
}
