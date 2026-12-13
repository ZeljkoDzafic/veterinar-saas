<?php

declare(strict_types=1);

namespace App\Domain\Billing\Deposits;

use RuntimeException;

/** Nedozvoljena radnja nad depozitom. `reason` je stabilan kôd (`invalid_transition`, `deposit_exceeds_balance`, ...). */
final class DepositException extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct((string) __('deposits.errors.'.$reason));
    }
}
