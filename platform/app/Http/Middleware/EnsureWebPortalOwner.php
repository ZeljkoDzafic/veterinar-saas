<?php

namespace App\Http\Middleware;

use App\Models\Owner;
use App\Support\Portal\PortalSession;
use App\Support\Tenancy\OwnerContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Web portal gate (spec 007, ADR-0018). The browser session holds the id of an owner row that was
 * proven by a one-time code or registered password; on EVERY request this middleware re-loads that row, refuses a stale,
 * deactivated, deleted or anonymized one, enforces idle and absolute timeouts, and only then puts
 * the owner id into the database context so the owner-scoped RLS policies (ADR-0016) apply
 * exactly as for the API. The context is cleared when the request ends. Staff sessions are a
 * different guard and never satisfy this gate.
 */
class EnsureWebPortalOwner
{
    public function __construct(private readonly OwnerContext $context, private readonly PortalSession $portal) {}

    public function handle(Request $request, Closure $next): Response
    {
        $owner = $this->portal->resolve($request);
        if (! $owner instanceof Owner) {
            return $request->isMethod('GET') ? redirect()->guest(route('portal.login')) : redirect()->route('portal.login');
        }

        $this->context->apply($owner);
        $request->setUserResolver(fn () => $owner);
        View::share('portalOwner', $owner);
        View::share('portalCtx', $this->portal->context($owner, $request));

        try {
            return $next($request);
        } finally {
            $this->context->clear();
        }
    }
}
