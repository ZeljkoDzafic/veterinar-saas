<?php

namespace App\Domain\Billing\SubscriptionPayments\Gateway\Drivers;

use App\Domain\Billing\SubscriptionPayments\Gateway\CheckoutContext;
use App\Domain\Billing\SubscriptionPayments\Gateway\CheckoutSession;
use App\Domain\Billing\SubscriptionPayments\Gateway\PaymentGateway;
use App\Domain\Billing\SubscriptionPayments\Gateway\PaymentGatewayException;
use App\Domain\Billing\SubscriptionPayments\Gateway\WebhookEvent;
use App\Models\SubscriptionPayment;

/**
 * Rucno placanje: nalog za uplatu (primalac iz LEGAL_COMPANY_*, racun iz PAYMENTS_MANUAL_*, poziv na broj = reference_number, rok placanja). Nema
 * webhooka ni kartice: plan se dodjeljuje tek kad platformski admin rucno potvrdi uplatu (SubscriptionPayments::confirmManually). Aktivan tek kad
 * su racun banke, naziv i adresa primaoca upisani (fail-closed). Format poziva na broj prema modelu banke nije propisan [PROVJERA sa bankom].
 */
class ManualGateway implements PaymentGateway
{
    public function driver(): string
    {
        return 'manual';
    }

    public function isActive(): bool
    {
        return $this->filled(config('payments.manual.bank_account'))
            && $this->filled(config('payments.company.legal_name'))
            && $this->filled(config('payments.company.address'));
    }

    public function supports(string $feature): bool
    {
        return $feature === self::FEATURE_MANUAL_CONFIRMATION;
    }

    public function createCheckout(SubscriptionPayment $payment, CheckoutContext $context): CheckoutSession
    {
        if (! $this->isActive()) {
            throw PaymentGatewayException::because(PaymentGatewayException::UNAVAILABLE);
        }

        $instructions = [
            'recipient' => $this->text('payments.company.legal_name'),
            'recipient_address' => $this->text('payments.company.address'),
        ];

        if ($this->filled(config('payments.company.tax_id'))) {
            $instructions['tax_id'] = $this->text('payments.company.tax_id');
        }

        if ($this->filled(config('payments.manual.bank_name'))) {
            $instructions['bank'] = $this->text('payments.manual.bank_name');
        }

        $instructions['account'] = $this->text('payments.manual.bank_account');
        $instructions['amount'] = number_format($payment->amount_minor / 100, 2, ',', '.').' '.trim($payment->currency);
        $instructions['reference'] = $payment->reference_number;
        $instructions['purpose'] = $context->description;

        if ($payment->due_on !== null) {
            $instructions['due'] = $payment->due_on->format('d.m.Y.');
        }

        return new CheckoutSession(CheckoutSession::INSTRUCTIONS, instructions: $instructions);
    }

    public function handleWebhook(string $rawBody, array $headers): ?WebhookEvent
    {
        throw PaymentGatewayException::because(PaymentGatewayException::UNSUPPORTED);
    }

    private function text(string $key): string
    {
        $value = config($key);

        return is_string($value) ? $value : '';
    }

    private function filled(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '' && ! str_starts_with(trim($value), '[');
    }
}
