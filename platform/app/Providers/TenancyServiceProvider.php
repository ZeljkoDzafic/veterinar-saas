<?php

namespace App\Providers;

use App\Support\Tenancy\TenantContext;
use Illuminate\Support\ServiceProvider;

class TenancyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantContext::class, function () {
            return new TenantContext;
        });

        $this->app->alias(TenantContext::class, 'tenant');

        // Bind current organization ID for RLS policies
        $this->app->bind('current_organization_id', function () {
            return app(TenantContext::class)->getTenantId();
        });
    }

    public function boot(): void
    {
        // Share tenant with all views
        view()->composer('*', function ($view) {
            $tenant = app(TenantContext::class)->getTenant();
            $view->with('currentOrganization', $tenant);
        });
    }
}
