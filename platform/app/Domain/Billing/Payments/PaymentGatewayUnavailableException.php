<?php

declare(strict_types=1);

namespace App\Domain\Billing\Payments;

use RuntimeException;

/** Online plaćanje nije podešeno (fail-closed): uplata ide na recepciji ili se evidentira ručno. */
final class PaymentGatewayUnavailableException extends RuntimeException
{
    public function __construct(public readonly string $gateway)
    {
        parent::__construct('Online plaćanje nije podešeno ('.$gateway.').');
    }
}
