<?php

namespace App\Http\Middleware;

use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Staff requests: the tenant is the one derived from the user's memberships (TenantContext).
 * A client may not choose it. If a client asserts a different organization (X-Organization-ID),
 * that is answered with the same 404 as a nonexistent organization, so organization ids cannot
 * be probed (A-01).
 */
class EnsureOrganizationAccess
{
    public function __construct(protected TenantContext $tenantContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        $tenant = $this->tenantContext->getTenant();
        if (! $tenant) {
            $this->tenantContext->clearDatabaseContext();
            abort(403, 'No organization assigned to this user.');
        }

        $asserted = $request->headers->get('X-Organization-ID');
        if ($asserted !== null && trim($asserted) !== '' && trim($asserted) !== (string) $tenant->getKey()) {
            $this->deny($user, $tenant->getKey(), 'asserted_other_organization');
        }

        if (! $user->belongsToOrganization($tenant)) {
            $this->deny($user, $tenant->getKey(), 'not_a_member');
        }

        // Auth may have been resolved after EnsureTenantContext; ensure DB RLS context matches.
        $this->tenantContext->applyToDatabase();

        return $next($request);
    }

    /** Uniform 404 to the client; the real reason goes to the audit trail (platform-level row). */
    private function deny(mixed $user, mixed $organizationId, string $reason): never
    {
        $this->tenantContext->clearDatabaseContext();
        app(AuditLogger::class)->record('tenant.access_denied', null, ['reason_code' => $reason], organizationId: null, userId: $user->getAuthIdentifier(), entityType: 'organization');

        abort(404);
    }
}
