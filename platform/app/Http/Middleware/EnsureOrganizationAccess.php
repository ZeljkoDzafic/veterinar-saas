<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizationAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        // Resolve/set tenant from authenticated user for web panel requests.
        $tenantService = app('tenant');
        $tenant = $tenantService->getTenant();
        if (! $tenant) {
            $defaultOrg = $user->organizations()->wherePivot('is_default', true)->first() ?: $user->organizations()->first();
            if ($defaultOrg) {
                $tenantService->setTenant($defaultOrg);
                $tenant = $defaultOrg;
            }
        }

        if (! $tenant) {
            $tenantService->clearDatabaseContext();
            abort(403, 'No organization assigned to this user.');
        }

        if (! $user->belongsToOrganization($tenant)) {
            $tenantService->clearDatabaseContext();
            abort(403, 'Access denied to this organization');
        }

        // Auth may have been resolved after EnsureTenantContext; ensure DB RLS context matches.
        $tenantService->applyToDatabase();

        return $next($request);
    }
}
