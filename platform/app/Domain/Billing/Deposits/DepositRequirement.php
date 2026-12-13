<?php

declare(strict_types=1);

namespace App\Domain\Billing\Deposits;

/** Depozit koji usluga traži: iznos (već izračunat iz iznosa ili procenta), valuta, rok uplate i pravilo povrata. */
final readonly class DepositRequirement
{
    public function __construct(
        public string $amount,
        public string $currency,
        public int $dueHours,
        public int $refundHours,
        public bool $forfeitOnNoShow,
    ) {}
}
