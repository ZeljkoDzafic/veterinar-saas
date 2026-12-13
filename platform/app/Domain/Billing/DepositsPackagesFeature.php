<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use App\Domain\Billing\Plans\EntitlementService;

/**
 * Jedno mjesto za pitanje "radi li E-02 za ovu ambulantu": zastavica `deposits_packages` (`config('deposits.enabled')`,
 * zadano ISKLJUČENA) I entitlement `deposits_packages` iz plana (D-01; bez provedbe plana je uvijek true). Dok je isključeno,
 * ništa se ne kreira, ne mijenja i ne obrađuje (ni observer ni komanda), a portal rute daju 404.
 */
final class DepositsPackagesFeature
{
    public function __construct(private readonly EntitlementService $entitlements) {}

    public function globallyEnabled(): bool
    {
        return (bool) config('deposits.enabled', false);
    }

    public function enabledFor(int|string|null $organizationId): bool
    {
        return $organizationId !== null && $this->globallyEnabled() && $this->entitlements->can((int) $organizationId, 'deposits_packages');
    }
}
