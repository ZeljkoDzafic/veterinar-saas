<?php

namespace App\Domain\Billing\SubscriptionPayments\Gateway\Drivers;

use App\Domain\Billing\SubscriptionPayments\Gateway\CheckoutContext;
use App\Domain\Billing\SubscriptionPayments\Gateway\CheckoutSession;
use App\Domain\Billing\SubscriptionPayments\Gateway\PaymentGateway;
use App\Domain\Billing\SubscriptionPayments\Gateway\PaymentGatewayException;
use App\Domain\Billing\SubscriptionPayments\Gateway\WebhookEvent;
use App\Models\SubscriptionPayment;

/**
 * Monri WebPay za PRETPLATU platforme (merchant platforme, kljucevi PAYMENTS_MONRI_*; vlastiti merchant platforme).
 * Oblik potpisa kao u ostalim proizvodima (digest = SHA-512(kljuc + order_number + iznos + valuta); callback `authorization: WP3-callback-digest
 * <SHA-512(kljuc + tijelo)>`). NEPOTVRDJENO [PROVJERA] naspram Monri sandboxa. Aktivan samo uz oba kljuca I PAYMENTS_DRIVER=monri.
 */
class MonriGateway implements PaymentGateway
{
    public function driver(): string
    {
        return 'monri';
    }

    public function isActive(): bool
    {
        return $this->key() !== '' && $this->token() !== '';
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

        $currency = trim($payment->currency);
        $fields = [
            'authenticity_token' => $this->token(),
            'digest' => hash('sha512', $this->key().$payment->reference_number.$payment->amount_minor.$currency),
            'amount' => (string) $payment->amount_minor,
            'currency' => $currency,
            'order_number' => $payment->reference_number,
            // Neutralan opis: platforma, ne vrsta usluge ambulante.
            'order_info' => $context->description,
            'transaction_type' => $this->text('payments.monri.transaction_type', 'purchase'),
            'language' => 'ba',
            'success_url_override' => $context->successUrl,
            'cancel_url_override' => $context->cancelUrl,
            'callback_url_override' => $context->callbackUrl,
        ];

        return new CheckoutSession(CheckoutSession::FORM, $this->text('payments.monri.base_url', 'https://ipgtest.monri.com').'/v2/form', $fields);
    }

    public function handleWebhook(string $rawBody, array $headers): ?WebhookEvent
    {
        if (! $this->isActive()) {
            throw PaymentGatewayException::because(PaymentGatewayException::UNAVAILABLE);
        }

        $header = $headers['authorization'] ?? '';
        $provided = trim(str_ireplace('WP3-callback-digest', '', $header));

        if ($provided === '' || ! hash_equals(hash('sha512', $this->key().$rawBody), $provided)) {
            throw PaymentGatewayException::because(PaymentGatewayException::INVALID_SIGNATURE);
        }

        $data = json_decode($rawBody, true);

        if (! is_array($data) || ! is_string($data['order_number'] ?? null)) {
            return null;
        }

        $approved = ($data['status'] ?? null) === 'approved' && (string) ($data['response_code'] ?? '') === '0000';
        $id = is_scalar($data['id'] ?? null) ? (string) $data['id'] : null;

        return new WebhookEvent(
            $id ?? hash('sha256', $rawBody),
            $approved ? WebhookEvent::SUCCEEDED : WebhookEvent::FAILED,
            $data['order_number'],
            is_numeric($data['amount'] ?? null) ? (int) $data['amount'] : -1,
            is_string($data['currency'] ?? null) ? $data['currency'] : '',
            $id,
        );
    }

    private function key(): string
    {
        return $this->text('payments.monri.merchant_key', '');
    }

    private function token(): string
    {
        return $this->text('payments.monri.authenticity_token', '');
    }

    private function text(string $key, string $default): string
    {
        $value = config($key);

        return is_string($value) && $value !== '' ? $value : $default;
    }
}
