<?php

namespace App\Domain\Billing\SubscriptionPayments\Gateway;

use App\Models\SubscriptionPayment;

/**
 * Jedinstvena granica prema nacinu naplate PRETPLATE platforme (manual | monri | stripe). Izbor ide iskljucivo kroz PaymentGatewayManager
 * (config/payments.php). Gateway nikad ne mijenja stanje pretplate: prevodi nalog u checkout i potpisan webhook u WebhookEvent; odluku o
 * aktivaciji donosi App\Domain\Billing\SubscriptionPayments\SubscriptionPayments.
 */
interface PaymentGateway
{
    public const FEATURE_CARD = 'card';

    public const FEATURE_WEBHOOK = 'webhook';

    public const FEATURE_MANUAL_CONFIRMATION = 'manual_confirmation';

    public function driver(): string;

    /** Driver je podesen i smije se koristiti (kljucevi/podaci primaoca prisutni). Inace fail-closed. */
    public function isActive(): bool;

    public function supports(string $feature): bool;

    /** @throws PaymentGatewayException (unavailable | unsupported) */
    public function createCheckout(SubscriptionPayment $payment, CheckoutContext $context): CheckoutSession;

    /**
     * Provjerava potpis nad SIROVIM tijelom i vraca parsiran dogadjaj; null za dogadjaj koji nas ne zanima.
     *
     * @param  array<string, string>  $headers  nazivi headera malim slovima
     *
     * @throws PaymentGatewayException (invalid_signature | unsupported | unavailable)
     */
    public function handleWebhook(string $rawBody, array $headers): ?WebhookEvent;
}
