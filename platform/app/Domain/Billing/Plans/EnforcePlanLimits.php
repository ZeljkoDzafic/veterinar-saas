<?php

declare(strict_types=1);

namespace App\Domain\Billing\Plans;

use App\Models\Animal;
use App\Models\ApiKey;
use App\Models\Document;
use App\Models\Owner;
use Illuminate\Database\Eloquent\Model;

/**
 * Tvrda granica plana (D-01) na Eloquent `creating` događaju, pa važi za Filament, API, portal i servise, a ne samo za
 * jedan ekran. Korisnici i jedinice grupacije se provode u `GroupUserLimit` / `OrganizationGroupService` (zaključavaju
 * red centrale). Dok je zastavica `plan_entitlements` isključena, `EntitlementService` ništa ne provjerava.
 */
final class EnforcePlanLimits
{
    private const int MB = 1048576;

    public function __construct(private readonly EntitlementService $entitlements) {}

    /** @throws PlanException */
    public function creating(Model $model): void
    {
        if (! $this->entitlements->enforced()) {
            return;
        }

        $orgId = $model->getAttribute('organization_id');
        if ($orgId === null || $orgId === '') {
            return;
        }
        $orgId = (int) $orgId;

        match (true) {
            $model instanceof Animal => $this->entitlements->assertCanAdd($orgId, 'animals'),
            $model instanceof Owner => $this->entitlements->assertCanAdd($orgId, 'owners'),
            $model instanceof Document => $this->entitlements->assertCanAdd($orgId, 'storage_mb', max(1, (int) ceil(((int) $model->getAttribute('file_size')) / self::MB))),
            $model instanceof ApiKey => $this->assertApiKey($orgId),
            default => null,
        };
    }

    private function assertApiKey(int $orgId): void
    {
        $this->entitlements->assertCan($orgId, 'api_access');
        $this->entitlements->assertCanAdd($orgId, 'api_keys');
    }
}
