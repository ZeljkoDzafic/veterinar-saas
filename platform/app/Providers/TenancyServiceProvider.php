<?php

namespace App\Providers;

use App\Support\Tenancy\OwnerContext;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\ServiceProvider;

class TenancyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Scoped, not singleton: long-lived workers (Octane/FrankenPHP worker mode) get a fresh
        // context per request/job instead of inheriting the previous tenant.
        $this->app->scoped(TenantContext::class, fn () => new TenantContext);

        $this->app->scoped(OwnerContext::class, fn () => new OwnerContext);

        $this->app->alias(TenantContext::class, 'tenant');

        $this->app->bind('current_organization_id', fn () => app(TenantContext::class)->getTenantId());
    }

    public function boot(): void
    {
        // Share the tenant with views lazily; never resolve it for guests.
        view()->composer('*', function ($view) {
            $view->with('currentOrganization', auth()->check() ? app(TenantContext::class)->getTenant() : null);
        });
    }
}
