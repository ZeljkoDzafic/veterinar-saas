<?php

namespace App\Jobs\Middleware;

use App\Support\Tenancy\TenantContext;
use Closure;
use InvalidArgumentException;

/**
 * Queue job middleware: run the job under the RLS context of ONE organization (A-02).
 * A job without an organization id is refused (fail-closed) rather than run unscoped.
 */
class InTenantContext
{
    public function __construct(private readonly int|string|null $organizationId) {}

    public function handle(object $job, Closure $next): mixed
    {
        if ($this->organizationId === null || $this->organizationId === '') {
            throw new InvalidArgumentException('Tenant-scoped job dispatched without organization id.');
        }

        return app(TenantContext::class)->runAs($this->organizationId, fn () => $next($job));
    }
}
