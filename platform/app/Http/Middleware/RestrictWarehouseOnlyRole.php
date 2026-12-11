<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Uloga "centralno skladište" (TD Aneks 3, 7.4) vidi SAMO zalihe: skladišta, artikle, serije i
 * prenos. Korisnik čije su sve uloge u tekućoj organizaciji `central_warehouse` ne može otvoriti
 * kliničke, vlasničke, naplatne ni ostale stranice panela (403), čak ni direktnim URL-om.
 * Ako korisnik ima i neku drugu ulogu u organizaciji, ograničenje se ne primjenjuje.
 */
class RestrictWarehouseOnlyRole
{
    public const ROLE = 'central_warehouse';

    /** Putanje (relativno, bez vodećeg "/") dozvoljene ovoj ulozi. */
    private const ALLOWED = [
        'practice',
        'practice/warehouses*',
        'practice/inventory-items*',
        'practice/stock-*',
        'practice/profile*',
        'practice/logout',
        'livewire/*',
    ];

    public function __construct(private readonly TenantContext $tenants) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $organizationId = $this->tenants->getTenantId();

        if (! $user instanceof User || $organizationId === null || ! $this->isWarehouseOnly($user, (int) $organizationId)) {
            return $next($request);
        }

        if ($request->is(self::ALLOWED)) {
            return $next($request);
        }

        app(AuditLogger::class)->record('access.denied_warehouse_role', null, ['path_group' => explode('/', trim($request->path(), '/'))[1] ?? 'root'], userId: $user->getKey(), entityType: 'panel');

        abort(403);
    }

    private function isWarehouseOnly(User $user, int $organizationId): bool
    {
        $keys = DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.user_id', $user->getKey())
            ->where('user_roles.organization_id', $organizationId)
            ->pluck('roles.key')
            ->all();

        return $keys !== [] && array_diff($keys, [self::ROLE]) === [];
    }
}
