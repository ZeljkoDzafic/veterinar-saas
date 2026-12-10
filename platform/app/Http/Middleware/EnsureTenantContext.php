<?php

namespace App\Http\Middleware;

use App\Support\Audit\ReadAuditAggregator;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;

class EnsureTenantContext
{
    public function __construct(protected TenantContext $tenantContext) {}

    public function handle(Request $request, Closure $next)
    {
        $tenant = $this->tenantContext->getTenant();

        if ($tenant) {
            view()->share('currentOrganization', $tenant);
            config(['app.current_organization_id' => $tenant->id]);
        }

        // Always apply (even empty) so DB RLS context cannot leak from a previous request on long-lived workers.
        $this->tenantContext->applyToDatabase();

        try {
            return $next($request);
        } finally {
            // Read audit rows need the organization context to still be in force (RLS WITH CHECK).
            app(ReadAuditAggregator::class)->flush();
            $this->tenantContext->clearDatabaseContext();
        }
    }
}
