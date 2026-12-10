<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use App\Support\Tenancy\SystemContext;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Public routes under /public/{slug}/...: the organization comes from the public slug (the
 * practice's own public address), is looked up with the system role, and everything after runs
 * as an ordinary tenant request, so RLS confines it to that one organization.
 */
class ResolvePublicTenant
{
    public function __construct(private readonly TenantContext $tenants) {}

    public function handle(Request $request, Closure $next): Response
    {
        $slug = (string) $request->route('slug');
        $organization = SystemContext::run(fn () => Organization::query()
            ->where('slug', $slug)->where('status', 'active')->first());

        abort_if($organization === null, 404);

        $this->tenants->setTenant($organization);

        try {
            return $next($request);
        } finally {
            $this->tenants->clearDatabaseContext();
        }
    }
}
