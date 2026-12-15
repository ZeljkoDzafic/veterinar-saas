<?php

namespace App\Domain\Billing\SubscriptionPayments\Gateway;

use RuntimeException;

/** Greska sloja naplate. Poruka je interna/generican kod: korisniku se nikad ne prikazuje sirov odgovor provajdera. */
class PaymentGatewayException extends RuntimeException
{
    public const UNAVAILABLE = 'unavailable';

    public const UNSUPPORTED = 'unsupported';

    public const INVALID_SIGNATURE = 'invalid_signature';

    public const PRICE_NOT_CONFIGURED = 'price_not_configured';

    private function __construct(public readonly string $reason)
    {
        parent::__construct('Payment gateway error: '.$reason);
    }

    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
