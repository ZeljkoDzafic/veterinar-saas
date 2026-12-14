<?php

namespace App\Providers;

use App\Auth\SystemScopedUserProvider;
use App\Domain\Billing\Deposits\AppointmentDepositObserver;
use App\Domain\Billing\Fiscalization\Ofs\InvoiceFiscalObserver;
use App\Domain\Billing\Payments\NullPaymentGateway;
use App\Domain\Billing\Payments\PaymentGateway;
use App\Domain\Billing\Plans\EnforcePlanLimits;
use App\Domain\Billing\SubscriptionPayments\Gateway\Drivers\ManualGateway;
use App\Domain\Billing\SubscriptionPayments\Gateway\Drivers\MonriGateway;
use App\Domain\Billing\SubscriptionPayments\Gateway\Drivers\StripeGateway;
use App\Domain\Billing\SubscriptionPayments\Gateway\PaymentGatewayManager;
use App\Domain\Clinical\Ai\AiGateway;
use App\Domain\Clinical\Ai\AnthropicAiGateway;
use App\Domain\Clinical\Ai\NullAiGateway;
use App\Domain\Messaging\ChannelRegistry;
use App\Domain\Pets\Registry\AnimalRegistryGateway;
use App\Domain\Pets\Registry\NullRegistryGateway;
use App\Domain\Push\FcmPushSender;
use App\Domain\Push\NullPushSender;
use App\Domain\Push\PushSender;
use App\Models\Animal;
use App\Models\ApiKey;
use App\Models\Appointment;
use App\Models\Document;
use App\Models\Invoice;
use App\Models\Owner;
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
        $this->app->singleton(PaymentGatewayManager::class, fn (): PaymentGatewayManager => new PaymentGatewayManager([new ManualGateway, new MonriGateway, new StripeGateway]));
        $this->app->bindIf(PushSender::class, NullPushSender::class);
        // ADR-0017: AI nacrt bilješke. Bez flaga ili bez ključa je NullAiGateway (nikad mrežni poziv).
        $this->app->bind(AiGateway::class, function (): AiGateway {
            $key = config('services.anthropic.key');
            if (! config('ai.note_draft.enabled') || ! is_string($key) || $key === '') {
                return new NullAiGateway;
            }
            $model = config('ai.note_draft.model');

            return new AnthropicAiGateway($key, is_string($model) && $model !== '' ? $model : 'claude-sonnet-5-5');
        });
        // E-02: online plaćanje depozita. Nijedan provajder nije odabran: svaka vrijednost `deposits.gateway` je Null (fail-closed).
        // Kad se odabere (Monri/Stripe), adapter implementira PaymentGateway i ovdje dobija svoj `match` slučaj.
        $this->app->bind(PaymentGateway::class, fn (): PaymentGateway => new NullPaymentGateway);
        // E-05: registar životinja nije odabran; bilo koja druga vrijednost od 'null' je i dalje Null (fail-closed).
        $this->app->bind(AnimalRegistryGateway::class, fn (): AnimalRegistryGateway => new NullRegistryGateway);
        $this->app->bind(PushSender::class, function () {
            $fcm = (array) config('push.fcm');
            $sender = new FcmPushSender(
                (string) ($fcm['project_id'] ?? ''), (string) ($fcm['client_email'] ?? ''), (string) ($fcm['private_key'] ?? ''), (int) ($fcm['timeout_seconds'] ?? 10),
            );

            // Fail-closed: disabled flag or missing credentials means no network call at all.
            return config('push.enabled') === true && $sender->isConfigured() ? $sender : new NullPushSender;
        });
        $this->app->singleton(ChannelRegistry::class);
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

        // E-02: depozit i paket vezani za termin (no-op dok `deposits_packages` nije uključen za ambulantu).
        Appointment::observe(AppointmentDepositObserver::class);

        // Fiscalisation (OFS, Republika Srpska) hooks into every invoice -> paid transition; inert unless an organization has active fiscal settings.
        Invoice::observe(InvoiceFiscalObserver::class);

        // D-01: tvrda granica plana pri kreiranju (iza zastavice `plan_entitlements`; isključena = bez ikakve provjere).
        Owner::creating(fn (Owner $m) => app(EnforcePlanLimits::class)->creating($m));
        Animal::creating(fn (Animal $m) => app(EnforcePlanLimits::class)->creating($m));
        Document::creating(fn (Document $m) => app(EnforcePlanLimits::class)->creating($m));
        ApiKey::creating(fn (ApiKey $m) => app(EnforcePlanLimits::class)->creating($m));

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
