<?php

namespace App\Domain\Billing\SubscriptionPayments\Gateway\Drivers;

use App\Domain\Billing\SubscriptionPayments\Gateway\CheckoutContext;
use App\Domain\Billing\SubscriptionPayments\Gateway\CheckoutSession;
use App\Domain\Billing\SubscriptionPayments\Gateway\PaymentGateway;
use App\Domain\Billing\SubscriptionPayments\Gateway\PaymentGatewayException;
use App\Domain\Billing\SubscriptionPayments\Gateway\WebhookEvent;
use App\Models\SubscriptionPayment;
use Stripe\Exception\SignatureVerificationException;
use Stripe\StripeClient;
use Stripe\Webhook;
use Throwable;

/**
 * Stripe Checkout (`mode=payment`, jednokratna uplata mjesec dana; bez ponavljanja) preko `stripe/stripe-php`. Iznos i valuta dolaze iz INTERNOG naloga
 * (`price_data`), `client_reference_id` = poziv na broj. Webhook: potpis `Stripe-Signature` provjerava biblioteka nad SIROVIM tijelom;
 * `checkout.session.completed` sa `payment_status=paid` i `checkout.session.async_payment_succeeded` = uplata, `async_payment_failed` = neuspjeh.
 * VLASTITI kljucevi platforme (PAYMENTS_STRIPE_*), razliciti od STRIPE_WEBHOOK_SECRET za naplatu racuna. Aktivan uz oba kljuca I PAYMENTS_DRIVER=stripe.
 * NEPOTVRDJENO [PROVJERA]: nije probano naspram zivog Stripe naloga ni sandboxa.
 */
class StripeGateway implements PaymentGateway
{
    public function driver(): string
    {
        return 'stripe';
    }

    public function isActive(): bool
    {
        return $this->secret() !== '' && $this->webhookSecret() !== '';
    }

    public function supports(string $feature): bool
    {
        return in_array($feature, [self::FEATURE_CARD, self::FEATURE_WEBHOOK], true);
    }

    public function createCheckout(SubscriptionPayment $payment, CheckoutContext $context): CheckoutSession
    {
        if (! $this->isActive()) {
            throw PaymentGatewayException::because(PaymentGatewayException::UNAVAILABLE);
        }

        try {
            $session = $this->client()->checkout->sessions->create([
                'mode' => 'payment',
                'client_reference_id' => $payment->reference_number,
                'customer_email' => $context->customerEmail,
                'success_url' => $context->successUrl,
                'cancel_url' => $context->cancelUrl,
                'line_items' => [[
                    'quantity' => 1,
                    'price_data' => [
                        'currency' => strtolower(trim($payment->currency)),
                        'unit_amount' => $payment->amount_minor,
                        'product_data' => ['name' => $context->description],
                    ],
                ]],
            ]);
        } catch (Throwable) {
            throw PaymentGatewayException::because(PaymentGatewayException::UNAVAILABLE);
        }

        if (! is_string($session->url ?? null) || ! is_string($session->id ?? null)) {
            throw PaymentGatewayException::because(PaymentGatewayException::UNAVAILABLE);
        }

        return new CheckoutSession(CheckoutSession::REDIRECT, $session->url, providerReference: $session->id);
    }

    public function handleWebhook(string $rawBody, array $headers): ?WebhookEvent
    {
        if (! $this->isActive()) {
            throw PaymentGatewayException::because(PaymentGatewayException::UNAVAILABLE);
        }

        try {
            $event = Webhook::constructEvent($rawBody, $headers['stripe-signature'] ?? '', $this->webhookSecret(), (int) config('payments.stripe.tolerance_seconds', 300));
        } catch (SignatureVerificationException|\UnexpectedValueException) {
            throw PaymentGatewayException::because(PaymentGatewayException::INVALID_SIGNATURE);
        }

        $object = $event->data->object ?? null;
        $reference = is_object($object) && is_string($object->client_reference_id ?? null) ? $object->client_reference_id : null;

        if ($reference === null) {
            return null;
        }

        $succeeded = ($event->type === 'checkout.session.completed' && ($object->payment_status ?? null) === 'paid')
            || $event->type === 'checkout.session.async_payment_succeeded';
        $failed = $event->type === 'checkout.session.async_payment_failed';

        if (! $succeeded && ! $failed) {
            return null;
        }

        return new WebhookEvent(
            (string) $event->id,
            $succeeded ? WebhookEvent::SUCCEEDED : WebhookEvent::FAILED,
            $reference,
            (int) ($object->amount_total ?? -1),
            strtoupper((string) ($object->currency ?? '')),
            is_string($object->payment_intent ?? null) ? $object->payment_intent : (is_string($object->id ?? null) ? $object->id : null),
        );
    }

    private function client(): StripeClient
    {
        return new StripeClient($this->secret());
    }

    private function secret(): string
    {
        $v = config('payments.stripe.secret_key');

        return is_string($v) ? $v : '';
    }

    private function webhookSecret(): string
    {
        $v = config('payments.stripe.webhook_secret');

        return is_string($v) ? $v : '';
    }
}
