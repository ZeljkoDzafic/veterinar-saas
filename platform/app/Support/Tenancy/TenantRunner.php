<?php

namespace App\Support\Tenancy;

use App\Models\Organization;

/**
 * Scheduler/command helper: iterate organizations and run work in each one's RLS context.
 * Listing the organizations is the only system-scope step; the work itself is tenant-scoped.
 */
class TenantRunner
{
    public function __construct(private readonly TenantContext $tenants) {}

    /** @return list<int> */
    public function organizationIds(): array
    {
        return SystemContext::run(fn () => Organization::query()
            ->where('status', 'active')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all());
    }

    /**
     * @param  callable(int): mixed  $callback
     * @param  list<int>|null  $only
     */
    public function eachOrganization(callable $callback, ?array $only = null): void
    {
        foreach ($only ?? $this->organizationIds() as $organizationId) {
            $this->tenants->runAs($organizationId, fn () => $callback($organizationId));
        }
    }
}
