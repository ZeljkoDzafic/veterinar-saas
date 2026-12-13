<?php

namespace App\Domain\Groups;

use App\Domain\Billing\Plans\EntitlementService;
use App\Domain\Billing\Plans\PlanLimitExceededException;
use App\Models\Organization;
use App\Support\Tenancy\SystemContext;
use Illuminate\Support\Facades\DB;

/**
 * TG-10: ograničenje broja korisnika grupacije (`config/groups.php` -> `max_users`, TD Aneks 3, 2.1).
 * Grupacija je centrala i sve njene jedinice; korisnik koji pripada u više jedinica broji se jednom.
 * Samostalna organizacija (bez grupe) nema ovo ograničenje.
 *
 * Provjera i dodavanje idu u jednoj transakciji uz `FOR UPDATE` na redu centrale, pa dva paralelna
 * dodavanja ne mogu preći ograničenje. Brojanje prelazi granicu tenanta, zato je uski SystemContext
 * upit koji vraća samo brojeve, nikad redove (kao `OrganizationGroupService::childCount`).
 */
class GroupUserLimit
{
    public function __construct(private readonly ?EntitlementService $entitlements = null) {}

    public function limit(): int
    {
        return (int) config('groups.max_users', 0);
    }

    /** Id centrale grupe kojoj organizacija pripada (centrala je sama svoja), ili null za samostalnu. */
    public function groupRootId(Organization $organization): ?int
    {
        return match (true) {
            $organization->organization_type === Organization::TYPE_HEADQUARTERS => (int) $organization->getKey(),
            in_array($organization->organization_type, Organization::TYPE_UNITS, true) && $organization->parent_id !== null => $organization->parent_id,
            default => null,
        };
    }

    /** Broj različitih aktivnih korisnika u grupi organizacije (0 za samostalnu). */
    public function usedBy(Organization $organization): int
    {
        $root = $this->groupRootId($organization);

        return $root === null ? 0 : $this->count($root, null);
    }

    /**
     * Baca izuzetak ako bi dodavanje korisnika prešlo ograničenje. Mora se zvati unutar transakcije
     * koja je i upisuje pripadnost, jer se zaključan red centrale drži do kraja transakcije.
     *
     * @throws GroupRuleViolation
     */
    public function assertCanAdd(Organization $organization, int $userId): void
    {
        $root = $this->groupRootId($organization);
        $plan = $this->entitlements ?? app(EntitlementService::class);
        $planLimit = $plan->limit((int) $organization->getKey(), 'users');

        // Samostalna organizacija nema tvrdu granicu grupacije, ali je plan (iza zastavice) ipak ograničava.
        if ($root === null && $planLimit === null) {
            return;
        }
        if ($root !== null && $this->limit() <= 0 && $planLimit === null) {
            return;
        }

        if (DB::transactionLevel() === 0) {
            throw new \LogicException('GroupUserLimit::assertCanAdd must run inside a transaction.');
        }

        $scope = $root ?? (int) $organization->getKey();
        SystemContext::run(fn () => DB::selectOne('SELECT id FROM organizations WHERE id = ? FOR UPDATE', [$scope]));

        if ($this->isMember($scope, $userId)) {
            return; // već je u grupi, nova pripadnost ne povećava broj
        }

        $count = $this->count($scope, null);

        if ($root !== null && $this->limit() > 0 && $count >= $this->limit()) {
            throw new GroupRuleViolation(__('groups.errors.user_limit_reached', ['limit' => $this->limit()]));
        }

        if ($planLimit !== null) {
            try {
                $plan->assertCanAdd((int) $organization->getKey(), 'users', 1, $count);
            } catch (PlanLimitExceededException $e) {
                throw new GroupRuleViolation($e->getMessage(), 0, $e);
            }
        }
    }

    /**
     * Dodaje korisnika organizaciji uz provjeru ograničenja (jedan ulaz za sva mjesta dodavanja).
     *
     * @param  array<string, mixed>  $pivot
     *
     * @throws GroupRuleViolation
     */
    public function attach(Organization $organization, int $userId, array $pivot = []): void
    {
        DB::transaction(function () use ($organization, $userId, $pivot): void {
            $this->assertCanAdd($organization, $userId);
            $organization->users()->syncWithoutDetaching([$userId => $pivot]);
        });
    }

    private function isMember(int $root, int $userId): bool
    {
        return (bool) SystemContext::run(fn () => DB::table('user_organizations as uo')
            ->join('organizations as o', 'o.id', '=', 'uo.organization_id')
            ->where('uo.user_id', $userId)->whereNull('uo.left_at')->whereNull('o.deleted_at')
            ->where(fn ($q) => $q->where('o.id', $root)->orWhere('o.parent_id', $root))
            ->exists());
    }

    private function count(int $root, ?int $exceptUserId): int
    {
        return (int) SystemContext::run(function () use ($root, $exceptUserId) {
            $query = DB::table('user_organizations as uo')
                ->join('organizations as o', 'o.id', '=', 'uo.organization_id')
                ->whereNull('uo.left_at')->whereNull('o.deleted_at')
                ->where(fn ($q) => $q->where('o.id', $root)->orWhere('o.parent_id', $root));
            if ($exceptUserId !== null) {
                $query->where('uo.user_id', '!=', $exceptUserId);
            }

            return $query->distinct()->count('uo.user_id');
        });
    }
}
