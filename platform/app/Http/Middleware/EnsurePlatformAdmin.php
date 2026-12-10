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
