<?php

declare(strict_types=1);

namespace App\Domain\Billing\Plans;

use App\Models\Organization;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\SystemContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * D-01 / ADR-0020: JEDAN izvor istine za pitanje "šta ambulanta smije prema svom planu".
 *
 *  - `can(org, feature)`: da li je funkcija u planu.
 *  - `limit(org, key)`: efektivni limit (null = neograničeno).
 *  - `usage(org, key)`: trenutna potrošnja (samo brojevi).
 *  - `assertCanAdd` / `assertCan`: provedba pri kreiranju; baca PlanException (422, ne 500).
 *
 * ZASTAVICA `plan_entitlements` (`config('plans.enabled')`, zadano isključena): dok je isključena `can()` je uvijek
 * true, `limit()` je uvijek null i nijedna provjera ne baca. To je garancija da uključenje koda ne mijenja postojeće
 * ponašanje. Plan NIKAD ne ulazi u autorizaciju (Policy/Gate); to je zasebno pitanje od "ko smije".
 *
 * Jedinice grupacije koriste plan centrale; `users`, `clinics`, `pharmacies` se broje po grupaciji, a ostali limiti po
 * ambulanti. Brojanje prelazi granicu tenanta (centrala/sestrinske jedinice), zato je uski SystemContext upit koji vraća
 * samo brojeve i polja plana, nikad redove (SystemContextUsageTest).
 *
 * Provedba nije transakciono zaključana (osim korisnika grupacije, `GroupUserLimit`): dva istovremena kreiranja na
 * granici mogu prijeći limit za 1. Limit plana je komercijalna, ne sigurnosna granica.
 */
final class EntitlementService
{
    public const string FLAG = 'plan_entitlements';

    private const int MB = 1048576;

    public function __construct(private readonly PlanCatalog $plans, private readonly AuditLogger $audit) {}

    public function catalog(): PlanCatalog
    {
        return $this->plans;
    }

    public function enforced(): bool
    {
        return (bool) config('plans.enabled', false);
    }

    /** Organizacija koja drži plan: centrala za jedinice grupacije, inače sama organizacija. */
    public function planOwnerId(int $organizationId): int
    {
        $row = SystemContext::run(fn () => DB::selectOne('SELECT id, organization_type, parent_id FROM organizations WHERE id = ?', [$organizationId]));
        if ($row === null) {
            return $organizationId;
        }

        return in_array($row->organization_type, Organization::TYPE_UNITS, true) && $row->parent_id !== null
            ? (int) $row->parent_id
            : $organizationId;
    }

    public function state(int $organizationId, ?CarbonImmutable $now = null): PlanState
    {
        $now ??= CarbonImmutable::now();
        $ownerId = $this->planOwnerId($organizationId);
        $row = SystemContext::run(fn () => DB::selectOne('SELECT plan_code, trial_ends_at, subscription_ends_at FROM organizations WHERE id = ?', [$ownerId]));

        $assigned = $row?->plan_code !== null && $row->plan_code !== '' ? (string) $row->plan_code : null;
        $code = $this->plans->resolveCode($assigned);
        $fallback = $this->plans->fallbackCode();
        $trialEnd = $row?->trial_ends_at !== null ? CarbonImmutable::parse((string) $row->trial_ends_at, 'UTC') : null;
        $subEnd = $row?->subscription_ends_at !== null ? CarbonImmutable::parse((string) $row->subscription_ends_at, 'UTC') : null;

        if ($assigned === null) {
            return new PlanState($code, null, 'unassigned', null, $ownerId);
        }
        // Nepoznat kôd (npr. uklonjen iz konfiguracije) = fallback, nikad povoljniji plan.
        if (! $this->plans->exists($assigned)) {
            return new PlanState($fallback, $assigned, 'lapsed', null, $ownerId);
        }
        if (! $this->plans->requiresSubscription($assigned)) {
            return new PlanState($code, $assigned, 'active', null, $ownerId);
        }

        if ($subEnd !== null) {
            if ($subEnd->greaterThanOrEqualTo($now)) {
                return new PlanState($code, $assigned, 'active', $subEnd, $ownerId);
            }
            $graceEnd = $subEnd->addDays($this->plans->graceDays());

            return $graceEnd->greaterThanOrEqualTo($now)
                ? new PlanState($code, $assigned, 'grace', $graceEnd, $ownerId)
                : new PlanState($fallback, $assigned, 'lapsed', $subEnd, $ownerId);
        }

        if ($trialEnd !== null) {
            return $trialEnd->greaterThanOrEqualTo($now)
                ? new PlanState($code, $assigned, 'trial', $trialEnd, $ownerId)
                : new PlanState($fallback, $assigned, 'trial_expired', $trialEnd, $ownerId);
        }

        // Ručno dodijeljen plan bez datuma (platform admin): važi dok ga ne promijeni.
        return new PlanState($code, $assigned, 'active', null, $ownerId);
    }

    public function planCode(int $organizationId): string
    {
        return $this->state($organizationId)->code;
    }

    public function can(int $organizationId, string $feature): bool
    {
        if (! $this->enforced()) {
            return true;
        }

        return $this->plans->includes($this->state($organizationId)->code, $feature);
    }

    /** @throws FeatureNotInPlanException */
    public function assertCan(int $organizationId, string $feature): void
    {
        if (! $this->can($organizationId, $feature)) {
            throw new FeatureNotInPlanException($feature, $this->planCode($organizationId));
        }
    }

    /** Limit iz plana, bez obzira na zastavicu (za prikaz); null = neograničeno. */
    public function planLimit(int $organizationId, string $key): ?int
    {
        $limit = $this->plans->limit($this->state($organizationId)->code, $key);

        return $this->capByGroupHardLimit($organizationId, $key, $limit);
    }

    /** Efektivni limit: null dok je zastavica isključena ili je limit neograničen. */
    public function limit(int $organizationId, string $key): ?int
    {
        return $this->enforced() ? $this->planLimit($organizationId, $key) : null;
    }

    /** Potrošnja za limit (samo broj). */
    public function usage(int $organizationId, string $key): int
    {
        $ownerId = $this->planOwnerId($organizationId);

        return (int) SystemContext::run(fn () => match ($key) {
            'users' => $this->countUsers($ownerId),
            'clinics' => $this->countUnits($ownerId, Organization::TYPE_CLINIC),
            'pharmacies' => $this->countUnits($ownerId, Organization::TYPE_PHARMACY),
            'animals' => DB::table('animals')->where('organization_id', $organizationId)->whereNull('deleted_at')->count(),
            'owners' => DB::table('owners')->where('organization_id', $organizationId)->whereNull('deleted_at')->whereNull('anonymized_at')->count(),
            'storage_mb' => (int) ceil(((int) DB::table('documents')->where('organization_id', $organizationId)->whereNull('deleted_at')->sum('file_size')) / self::MB),
            'api_keys' => DB::table('api_keys')->where('organization_id', $organizationId)->whereNull('revoked_at')->where('expires_at', '>', now())->count(),
            default => 0,
        });
    }

    /**
     * @param  int  $adding  koliko se dodaje (za `storage_mb`: MB novog fajla)
     * @param  int|null  $current  poznata trenutna potrošnja (npr. već zaključano brojanje korisnika)
     *
     * @throws PlanLimitExceededException
     */
    public function assertCanAdd(int $organizationId, string $key, int $adding = 1, ?int $current = null): void
    {
        $limit = $this->limit($organizationId, $key);
        if ($limit === null) {
            return;
        }

        $used = $current ?? $this->usage($organizationId, $key);
        if ($used + $adding > $limit) {
            throw new PlanLimitExceededException($key, $limit, $this->planCode($organizationId));
        }
    }

    /** Poziva se iz model `creating` događaja; za nepoznat ključ ne radi ništa. */
    public function enforceOnCreate(?int $organizationId, string $key, int $adding = 1): void
    {
        if ($organizationId === null || ! $this->enforced()) {
            return;
        }

        $this->assertCanAdd($organizationId, $key, $adding);
    }

    /**
     * Pregled za stranicu ambulante i admina: plan, stanje, limiti, entitlements i potrošnja.
     *
     * @return array{plan: string, label: string, status: string, ends_at: ?CarbonImmutable, enforced: bool, example: bool, assigned: ?string, group_owner: bool, limits: array<string, ?int>, entitlements: array<string, bool>, usage: array<string, int>}
     */
    public function summary(int $organizationId): array
    {
        $state = $this->state($organizationId);
        $limits = [];
        $usage = [];
        foreach ($this->plans->limitKeys() as $key) {
            $limits[$key] = $this->planLimit($organizationId, $key);
            $usage[$key] = $this->usage($organizationId, $key);
        }
        $features = [];
        foreach ($this->plans->featureKeys() as $feature) {
            $features[$feature] = $this->plans->includes($state->code, $feature);
        }

        return [
            'plan' => $state->code,
            'label' => $this->plans->label($state->code),
            'status' => $state->status,
            'ends_at' => $state->endsAt instanceof CarbonImmutable ? $state->endsAt : null,
            'enforced' => $this->enforced(),
            'example' => $this->plans->isExample($state->code),
            'assigned' => $state->assignedCode,
            'group_owner' => $state->ownerOrganizationId !== $organizationId,
            'limits' => $limits,
            'entitlements' => $features,
            'usage' => $usage,
        ];
    }

    /**
     * Dodjela plana (platform admin). Audit nosi samo stari i novi kôd.
     *
     * @throws InvalidArgumentException nepoznat kôd plana
     */
    public function assignPlan(Organization $organization, ?string $code, int|string|null $userId = null): void
    {
        if ($code !== null && $code !== '' && ! $this->plans->exists($code)) {
            throw new InvalidArgumentException('Nepoznat plan.');
        }
        $code = $code === '' ? null : $code;
        $previous = $organization->plan_code;
        if ($previous === $code) {
            return;
        }

        $organization->forceFill(['plan_code' => $code, 'plan_assigned_at' => $code === null ? null : now()])->save();

        $this->audit->record('organization.plan_assigned', $organization, ['from' => $previous, 'to' => $code], userId: $userId, entityType: 'organizations');
    }

    /** Nikad ne dozvoljava više od tvrdih granica grupacije iz config/groups.php. */
    private function capByGroupHardLimit(int $organizationId, string $key, ?int $limit): ?int
    {
        $hard = match ($key) {
            'users' => (int) config('groups.max_users', 0),
            'clinics' => (int) config('groups.limits.clinic', 0),
            'pharmacies' => (int) config('groups.limits.pharmacy', 0),
            default => 0,
        };
        if ($hard <= 0 || ! $this->ownerIsHeadquarters($organizationId)) {
            return $limit;
        }

        return $limit === null ? $hard : min($limit, $hard);
    }

    private function ownerIsHeadquarters(int $organizationId): bool
    {
        $ownerId = $this->planOwnerId($organizationId);

        return SystemContext::run(fn () => DB::table('organizations')->where('id', $ownerId)->value('organization_type')) === Organization::TYPE_HEADQUARTERS;
    }

    private function countUsers(int $ownerId): int
    {
        return (int) DB::table('user_organizations as uo')
            ->join('organizations as o', 'o.id', '=', 'uo.organization_id')
            ->whereNull('uo.left_at')->whereNull('o.deleted_at')
            ->where(fn ($q) => $q->where('o.id', $ownerId)->orWhere('o.parent_id', $ownerId))
            ->distinct()->count('uo.user_id');
    }

    private function countUnits(int $ownerId, string $type): int
    {
        return (int) DB::table('organizations')->where('parent_id', $ownerId)->where('organization_type', $type)->whereNull('deleted_at')->count();
    }
}
