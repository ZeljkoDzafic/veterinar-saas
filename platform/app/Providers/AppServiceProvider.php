<?php

namespace App\Providers;

use App\Auth\SystemScopedUserProvider;
use App\Domain\Push\NullPushSender;
use App\Domain\Push\PushSender;
use App\Models\PersonalAccessToken;
use App\Support\Sms\InfobipSmsGateway;
use App\Support\Sms\NullSmsGateway;
use App\Support\Sms\SmsGateway;
use App\Support\Tenancy\TenantContext;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bindIf(PushSender::class, NullPushSender::class);
        $this->app->bind(SmsGateway::class, function () {
            return match (config('services.sms.driver')) {
                'infobip' => new InfobipSmsGateway(
                    (string) config('services.sms.infobip.base_url'),
                    (string) config('services.sms.infobip.api_key'),
                    (string) config('services.sms.infobip.sender'),
                ),
                default => new NullSmsGateway, // fail-closed
            };
        });
    }

    public function boot(): void
    {
        // No Gate::before: platform_admin has NO implicit access (A-07, spec 003 "bez implicitnog
        // citanja klinickih podataka"). Platform abilities are explicit gates (PermissionRegistrar).

        Auth::provider('rls-eloquent', fn ($app, array $config) => new SystemScopedUserProvider($app['hash'], $config['model']));
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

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
