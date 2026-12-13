<?php

declare(strict_types=1);

namespace App\Domain\Billing\Plans;

use Carbon\CarbonInterface;

/**
 * Stvarno stanje plana ambulante: `code` je plan koji se PRIMJENJUJE (nakon isteka je to fallback), `assignedCode`
 * je ono što je dodijelio platform admin. `status`: unassigned | active | trial | grace | trial_expired | lapsed.
 */
final readonly class PlanState
{
    public function __construct(
        public string $code,
        public ?string $assignedCode,
        public string $status,
        public ?CarbonInterface $endsAt,
        public int $ownerOrganizationId,
    ) {}

    public function degraded(): bool
    {
        return in_array($this->status, ['trial_expired', 'lapsed'], true);
    }
}
