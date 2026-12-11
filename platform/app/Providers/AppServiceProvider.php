<?php

namespace App\Providers;

use App\Auth\SystemScopedUserProvider;
use App\Domain\Push\FcmPushGateway;
use App\Domain\Push\NullPushGateway;
use App\Domain\Push\PushGateway;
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
        $this->app->bind(PushGateway::class, function () {
            $fcm = (array) config('push.fcm');
            $gateway = new FcmPushGateway(
                (string) ($fcm['project_id'] ?? ''), (string) ($fcm['client_email'] ?? ''), (string) ($fcm['private_key'] ?? ''), (int) ($fcm['timeout_seconds'] ?? 10),
            );

            // Fail-closed: disabled flag or missing credentials means no network call at all.
            return config('push.enabled') === true && $gateway->isConfigured() ? $gateway : new NullPushGateway;
        });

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
