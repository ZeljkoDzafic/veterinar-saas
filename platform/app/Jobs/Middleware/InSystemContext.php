<?php

namespace App\Jobs\Middleware;

use App\Support\Tenancy\SystemContext;
use Closure;

/**
 * For jobs that are cross-tenant by design (public emergency intake). Use sparingly.
 */
class InSystemContext
{
    public function handle(object $job, Closure $next): mixed
    {
        return SystemContext::run(fn () => $next($job));
    }
}
