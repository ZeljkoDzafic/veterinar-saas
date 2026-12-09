<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;

class EnsureTenantContext
{
    public function __construct(protected TenantContext $tenantContext) {}

    public function handle(Request $request, Closure $next)
    {
        // Resolve tenant context
        $tenant = $this->tenantContext->getTenant();

        if ($tenant) {
            // Share with views
            view()->share('currentOrganization', $tenant);
            // Set app.current_organization_id for RLS
            config(['app.current_organization_id' => $tenant->id]);
        }

        return $next($request);
    }
}
