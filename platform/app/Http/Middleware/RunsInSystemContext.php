<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\SystemContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Public, cross-tenant-by-design endpoints (directory, emergency intake/status). The whole
 * request runs with the BYPASSRLS system role, so these controllers must respond with explicit
 * allow-lists only and must never accept record ids from the caller.
 */
class RunsInSystemContext
{
    public function handle(Request $request, Closure $next): Response
    {
        return SystemContext::run(fn () => $next($request));
    }
}
