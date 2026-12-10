<?php

namespace App\Providers;

use App\Support\Tenancy\TenantContext;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Super-admin bypass for Filament/policies during early MVP.
        Gate::before(function ($user, $ability) {
            return method_exists($user, 'hasRole') && $user->hasRole('platform_admin') ? true : null;
        });

        // Queue workers are long-lived: clear tenant DB context before each job.
        Queue::before(function (JobProcessing $event) {
            if (app()->bound(TenantContext::class)) {
                app(TenantContext::class)->clearDatabaseContext();
            }
        });

        Queue::after(function () {
            if (app()->bound(TenantContext::class)) {
                app(TenantContext::class)->clearDatabaseContext();
            }
        });

        Queue::failing(function () {
            if (app()->bound(TenantContext::class)) {
                app(TenantContext::class)->clearDatabaseContext();
            }
        });
    }
}
