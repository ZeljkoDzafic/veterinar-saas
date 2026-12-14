<?php

namespace App\Http\Middleware;

use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Platform panel only. Marks the database context as platform scope, which RLS honours for
 * non-clinical tables (organizations, users, memberships) and never for clinical data (A-07).
 */
class EnsurePlatformAdmin
{
    public function __construct(protected TenantContext $tenantContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        // user_roles is RLS-protected by user id. Authenticate has put the user in the session, but nothing
        // else on the platform panel tells the database who is asking (canAccessPanel runs in the system
        // context and leaves no user behind), so without this the role lookup is empty and every
        // platform administrator gets a 403.
        if (auth()->check()) {
            $this->tenantContext->applyToDatabase();
        }

        if (! auth()->check() || ! auth()->user()->hasRole('platform_admin')) {
            abort(403, 'Platform administrator access required');
        }

        $this->tenantContext->markPlatformAdmin();
        app(AuditLogger::class)->record('platform.access', null, ['path' => $request->path()], organizationId: null, entityType: 'platform');

        try {
            return $next($request);
        } finally {
            $this->tenantContext->clearDatabaseContext();
        }
    }
}
