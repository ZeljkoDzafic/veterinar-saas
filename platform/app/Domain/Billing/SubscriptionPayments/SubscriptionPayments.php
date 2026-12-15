<?php

namespace App\Domain\Billing\SubscriptionPayments;

use App\Domain\Billing\SubscriptionPayments\Events\PaymentConfirmed;
use App\Domain\Billing\SubscriptionPayments\Gateway\CheckoutContext;
use App\Domain\Billing\SubscriptionPayments\Gateway\CheckoutSession;
use App\Domain\Billing\SubscriptionPayments\Gateway\PaymentGateway;
use App\Domain\Billing\SubscriptionPayments\Gateway\PaymentGatewayException;
use App\Domain\Billing\SubscriptionPayments\Gateway\PaymentGatewayManager;
use App\Domain\Billing\SubscriptionPayments\Gateway\WebhookEvent;
use App\Models\Organization;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\SystemContext;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Jedina klasa koja mijenja subscription_payments.status i na osnovu uplate dodjeljuje plan ambulante (organizations.plan_code + subscription_ends_at za
 * period_months). Dodjela se desava SAMO nakon (a) rucne potvrde platformskog admina za `manual` nalog ili (b) potpisanog, neduplog webhooka cija referenca,
 * iznos i valuta odgovaraju internom nalogu (monri, stripe). Sve ostalo je fail-closed. Cijena nije izmisljena: PAYMENTS_SUBSCRIPTION_AMOUNT_<PLAN>_MINOR ili
 * `price` iz config/pricing.php (preporuka vlasnika, nije konacna odluka). Platformski dio radi kroz SystemContext (BYPASSRLS uloga samo za taj poziv).
 */
class SubscriptionPayments
{
    public function __construct(private readonly PaymentGatewayManager $gateways) {}

    /**
     * Iznos naloga u minor jedinicama; bez izvora cijene baca 'price_not_configured'.
     *
     * @return array{0: int, 1: string}
     *
     * @throws PaymentGatewayException
     */
    public function amountFor(string $planCode): array
    {
        if (config('pricing.plans.'.$planCode) === null) {
            throw PaymentGatewayException::because(PaymentGatewayException::PRICE_NOT_CONFIGURED);
        }

        $configured = config('payments.currency');
        $currency = is_string($configured) && $configured !== '' ? strtoupper($configured) : 'BAM';
        $override = config('payments.amount_minor.'.$planCode);

        if (is_numeric($override) && (int) $override > 0) {
            return [(int) $override, $currency];
        }

        $price = config('pricing.plans.'.$planCode.'.price.'.$currency);

        if (! is_numeric($price) || (float) $price <= 0) {
            throw PaymentGatewayException::because(PaymentGatewayException::PRICE_NOT_CONFIGURED);
        }

        return [(int) round(((float) $price) * 100), $currency];
    }

    /** Strana ambulante (kontekst organizacije): otvara ili vraca postojeci nalog za uplatu za aktivni driver. */
    public function request(Organization $organization, string $planCode, int|string|null $userId = null): SubscriptionPayment
    {
        $gateway = $this->gateways->active() ?? throw PaymentGatewayException::because(PaymentGatewayException::UNAVAILABLE);
        [$minor, $currency] = $this->amountFor($planCode);

        return DB::transaction(function () use ($organization, $planCode, $gateway, $minor, $currency, $userId): SubscriptionPayment {
            $pending = SubscriptionPayment::query()->where('organization_id', $organization->id)->where('status', SubscriptionPayment::PENDING)->lockForUpdate()->first();

            if ($pending !== null) {
                if ($pending->driver === $gateway->driver() && $pending->plan_code === $planCode && $pending->amount_minor === $minor && $pending->currency === $currency) {
                    return $pending;
                }

                $pending->update(['status' => SubscriptionPayment::CANCELLED]);
            }

            return SubscriptionPayment::create([
                'organization_id' => $organization->id,
                'plan_code' => $planCode,
                'period_months' => 1,
                'driver' => $gateway->driver(),
                'status' => SubscriptionPayment::PENDING,
                'amount_minor' => $minor,
                'currency' => $currency,
                'reference_number' => $this->newReference(),
                'due_on' => $gateway->driver() === 'manual' ? now()->addDays(max(1, (int) config('payments.manual.due_days', 7)))->toDateString() : null,
                'created_by_user_id' => $userId,
            ]);
        });
    }

    /** Checkout za vec otvoren nalog (driver naloga mora biti i dalje aktivan, inace fail-closed). */
    public function checkout(SubscriptionPayment $payment, CheckoutContext $context): CheckoutSession
    {
        $gateway = $this->gateways->forDriver($payment->driver) ?? throw PaymentGatewayException::because(PaymentGatewayException::UNAVAILABLE);
        $session = $gateway->createCheckout($payment, $context);

        if ($session->providerReference !== null && $payment->provider_reference !== $session->providerReference) {
            $payment->update(['provider_reference' => $session->providerReference]);
        }

        return $session;
    }

    /**
     * Rucna potvrda uplate (samo `manual` nalozi, samo platformski admin, obavezna napomena).
     *
     * @return bool true ako je ova potvrda promijenila stanje; false ako je nalog vec bio placen (idempotentno)
     *
     * @throws PaymentGatewayException (unsupported) za nalog koji nije rucni, nije u dozvoljenom stanju ili za korisnika koji nije platformski admin
     */
    public function confirmManually(SubscriptionPayment $payment, int|string $adminUserId, string $note): bool
    {
        $note = trim($note);

        if ($note === '' || ! $this->isPlatformAdmin($adminUserId)) {
            throw PaymentGatewayException::because(PaymentGatewayException::UNSUPPORTED);
        }

        $confirmed = $this->platform(function () use ($payment, $adminUserId, $note): ?SubscriptionPayment {
            $locked = SubscriptionPayment::withoutGlobalScopes()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->driver !== 'manual') {
                throw PaymentGatewayException::because(PaymentGatewayException::UNSUPPORTED);
            }

            if ($locked->status === SubscriptionPayment::PAID) {
                return null;
            }

            if (! in_array($locked->status, [SubscriptionPayment::PENDING, SubscriptionPayment::CANCELLED], true)) {
                throw PaymentGatewayException::because(PaymentGatewayException::UNSUPPORTED);
            }

            $this->settle($locked, $adminUserId, $note);
            app(AuditLogger::class)->record('subscription_payment.confirm_manual', $locked, ['rule' => 'platform_admin', 'driver' => 'manual', 'plan' => $locked->plan_code], $locked->organization_id, $adminUserId);

            return $locked;
        });

        if ($confirmed === null) {
            return false;
        }

        $this->announce($confirmed);

        return true;
    }

    /**
     * Webhook: potpis -> idempotencija po event id -> poklapanje naloga/iznosa -> dodjela plana.
     *
     * @param  array<string, string>  $headers  nazivi malim slovima
     * @return 'processed'|'duplicate'|'ignored'|'unknown_order'|'mismatch'|'not_pending'|'failed_recorded'
     *
     * @throws PaymentGatewayException (unavailable | invalid_signature | unsupported)
     */
    public function handleWebhook(string $driver, string $rawBody, array $headers): string
    {
        $gateway = $this->gateways->forDriver($driver) ?? throw PaymentGatewayException::because(PaymentGatewayException::UNAVAILABLE);

        if (! $gateway->supports(PaymentGateway::FEATURE_WEBHOOK)) {
            throw PaymentGatewayException::because(PaymentGatewayException::UNSUPPORTED);
        }

        $event = $gateway->handleWebhook($rawBody, $headers);

        if ($event === null) {
            return 'ignored';
        }

        $confirmed = null;
        $outcome = $this->platform(function () use ($driver, $event, &$confirmed): string {
            $inserted = DB::table('payment_webhook_events')->insertOrIgnore([
                'driver' => $driver, 'event_id' => $event->eventId, 'outcome' => 'processing', 'received_at' => now(),
            ]);

            if ($inserted === 0) {
                return 'duplicate';
            }

            $payment = SubscriptionPayment::withoutGlobalScopes()->where('driver', $driver)->where('reference_number', $event->orderReference)->lockForUpdate()->first();
            $outcome = $payment === null ? 'unknown_order' : $this->applyEvent($payment, $event, $confirmed);

            DB::table('payment_webhook_events')->where('driver', $driver)->where('event_id', $event->eventId)
                ->update(['outcome' => $outcome, 'payment_id' => $payment?->id]);

            return $outcome;
        });

        if ($confirmed instanceof SubscriptionPayment) {
            $this->announce($confirmed);
        }

        return $outcome;
    }

    /**
     * Podsjetnik: otvoreni RUCNI nalozi kojima rok istice u narednih N dana ili je istekao; najvise jednom dnevno po nalogu.
     *
     * @param  Closure(SubscriptionPayment): void  $notify
     */
    public function remindDue(Closure $notify): int
    {
        $horizon = now()->addDays(max(0, (int) config('payments.manual.reminder_days_before', 2)))->toDateString();

        return $this->platform(function () use ($horizon, $notify): int {
            $count = 0;

            SubscriptionPayment::withoutGlobalScopes()->where('driver', 'manual')->where('status', SubscriptionPayment::PENDING)
                ->whereNotNull('due_on')->where('due_on', '<=', $horizon)
                ->where(fn ($q) => $q->whereNull('last_reminded_at')->orWhere('last_reminded_at', '<', now()->startOfDay()))
                ->orderBy('due_on')->get()->each(function (SubscriptionPayment $payment) use ($notify, &$count): void {
                    $notify($payment);
                    $payment->update(['last_reminded_at' => now()]);
                    $count++;
                });

            return $count;
        });
    }

    private function applyEvent(SubscriptionPayment $payment, WebhookEvent $event, ?SubscriptionPayment &$confirmed): string
    {
        if ($payment->status !== SubscriptionPayment::PENDING) {
            return 'not_pending';
        }

        if ($event->type === WebhookEvent::FAILED) {
            $payment->update(['status' => SubscriptionPayment::FAILED, 'provider_reference' => $event->providerReference ?? $payment->provider_reference]);

            return 'failed_recorded';
        }

        if ($event->amountMinor !== $payment->amount_minor || strtoupper(trim($event->currency)) !== strtoupper(trim($payment->currency))) {
            app(AuditLogger::class)->record('subscription_payment.amount_mismatch', $payment, ['rule' => 'webhook_signature', 'driver' => $payment->driver], $payment->organization_id);

            return 'mismatch';
        }

        $payment->forceFill(['provider_reference' => $event->providerReference ?? $event->eventId]);
        $this->settle($payment, null, null);
        app(AuditLogger::class)->record('subscription_payment.confirm_webhook', $payment, ['rule' => 'webhook_signature', 'driver' => $payment->driver, 'plan' => $payment->plan_code], $payment->organization_id);
        $confirmed = $payment;

        return 'processed';
    }

    /** Oznaci placeno i dodijeli plan ambulanti do kraja placenog perioda (od kraja vazeceg perioda ako jos traje za isti plan, inace od danas). */
    private function settle(SubscriptionPayment $payment, int|string|null $adminUserId, ?string $note): void
    {
        $payment->update([
            'status' => SubscriptionPayment::PAID, 'paid_at' => now(), 'confirmed_by_user_id' => $adminUserId, 'confirmation_note' => $note,
        ]);

        $organization = Organization::withoutGlobalScopes()->whereKey($payment->organization_id)->lockForUpdate()->firstOrFail();
        $now = CarbonImmutable::now('UTC');
        $current = $organization->subscription_ends_at !== null ? CarbonImmutable::instance($organization->subscription_ends_at) : null;
        $base = $current !== null && $current->isAfter($now) && $organization->plan_code === $payment->plan_code ? $current : $now;

        $organization->forceFill([
            'plan_code' => $payment->plan_code,
            'plan_assigned_at' => $now,
            'subscription_ends_at' => $base->addMonthsNoOverflow($payment->period_months),
        ])->save();
    }

    private function isPlatformAdmin(int|string $userId): bool
    {
        return (bool) SystemContext::run(fn () => User::query()->find($userId)?->hasRole('platform_admin') === true);
    }

    private function announce(SubscriptionPayment $payment): void
    {
        event(new PaymentConfirmed(
            (string) $payment->id, (string) $payment->organization_id, $payment->driver, $payment->amount_minor, trim($payment->currency),
            $payment->reference_number, $payment->confirmed_by_user_id !== null ? (string) $payment->confirmed_by_user_id : null,
        ));
    }

    /**
     * Platformski kontekst (BYPASSRLS uloga samo za taj poziv). Pozivaju ga samo tokovi koji sami dokazuju ovlastenje: potpisan webhook,
     * ovjeren platformski admin ili scheduler.
     *
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    private function platform(Closure $work): mixed
    {
        return DB::transaction(fn () => SystemContext::run($work));
    }

    private function newReference(): string
    {
        for ($i = 0; $i < 8; $i++) {
            $reference = (string) random_int(1_000_000_000, 9_999_999_999);

            if (! SubscriptionPayment::withoutGlobalScopes()->where('reference_number', $reference)->exists()) {
                return $reference;
            }
        }

        throw PaymentGatewayException::because(PaymentGatewayException::UNAVAILABLE);
    }
}
