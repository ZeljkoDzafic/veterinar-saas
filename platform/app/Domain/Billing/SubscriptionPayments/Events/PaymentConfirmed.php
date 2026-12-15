<?php

namespace App\Domain\Billing\SubscriptionPayments\Events;

/**
 * 'payment.confirmed': uplata pretplate je potvrdjena (rucno od platformskog admina ili potpisanim webhookom (monri, stripe)).
 * Hook za fiskalni/racunovodstveni sloj; da li pretplata ambulanti trazi fiskalni racun je otvoreno pitanje (docs/PAYMENTS.md) i ovdje se NE
 * rjesava. Nosi samo identifikatore i iznos, nikad tajne ni sirovo tijelo webhooka.
 */
class PaymentConfirmed
{
    public const NAME = 'payment.confirmed';

    public function __construct(
        public readonly string $paymentId,
        public readonly string $organizationId,
        public readonly string $driver,
        public readonly int $amountMinor,
        public readonly string $currency,
        public readonly string $referenceNumber,
        public readonly ?string $confirmedByUserId,
    ) {}
}
