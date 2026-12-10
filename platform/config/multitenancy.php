<?php

// spatie/laravel-multitenancy is installed but NOT used: tenancy is implemented by
// App\Support\Tenancy\TenantContext (membership-derived) + PostgreSQL RLS (ADR-0007).
// Its default makes every queued job require a package-level "current tenant", which breaks
// jobs (and has no relation to our RLS context). Keep it inert until the dependency is removed.
return [
    'queues_are_tenant_aware_by_default' => false,
];
