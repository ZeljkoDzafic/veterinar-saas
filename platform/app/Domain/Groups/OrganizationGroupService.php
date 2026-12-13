<?php

namespace App\Domain\Groups;

use App\Domain\Billing\Plans\EntitlementService;
use App\Domain\Billing\Plans\PlanLimitExceededException;
use App\Models\Organization;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\SystemContext;
use Illuminate\Support\Facades\DB;

/**
 * Pravila grupacije: centrala (headquarters) je korijen, apoteke i ambulante su njena djeca.
 * Svaka jedinica ostaje zaseban tenant; ovdje se NE otvara klinicko citanje preko granice tenanta.
 *
 * Limiti (config/groups.php) se provjeravaju pod `FOR UPDATE` zakljucavanjem reda centrale, u istoj
 * transakciji kao upis jedinice, pa dva paralelna dodavanja ne mogu preci limit. Brojanje djece
 * prelazi granicu tenanta (RLS vidi samo vlastiti red), zato se izvodi uski SystemContext upit koji
 * vraca samo broj, nikad redove (SystemContextUsageTest, obrazlozenje u REVIEWED).
 */
class OrganizationGroupService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function limitFor(string $type): int
    {
        return (int) config("groups.limits.{$type}", 0);
    }

    /**
     * Postavlja tip i roditelja organizacije jednom transakcijom (sa provjerom pravila i audit-om).
     *
     * @throws GroupRuleViolation
     */
    public function assign(Organization $organization, string $type, ?int $parentId): Organization
    {
        return DB::transaction(function () use ($organization, $type, $parentId) {
            $organization->fill([
                'organization_type' => $type,
                'parent_id' => in_array($type, [Organization::TYPE_HEADQUARTERS, Organization::TYPE_STANDALONE], true) ? null : $parentId,
            ]);
            $organization->save();

            $this->audit->record('organization.group_changed', $organization, [
                'organization_type' => $type,
                'parent_id' => $organization->parent_id,
            ]);

            return $organization;
        });
    }

    /**
     * Poziva se iz Organization::saving. Direktan upis tipa/roditelja mora biti u transakciji, jer se
     * zakljucan red centrale drzi do kraja transakcije koja ukljucuje i sam upis.
     *
     * @throws GroupRuleViolation
     */
    public function guardDirectWrite(Organization $organization): void
    {
        $type = $organization->organization_type ?: Organization::TYPE_STANDALONE;
        $was = $organization->exists ? ($organization->getOriginal('organization_type') ?: Organization::TYPE_STANDALONE) : Organization::TYPE_STANDALONE;

        $changes = $organization->isDirty('organization_type') || $organization->isDirty('parent_id') || ! $organization->exists;
        if (! $changes || ($type === Organization::TYPE_STANDALONE && $was === Organization::TYPE_STANDALONE)) {
            return; // samostalne organizacije (i stari parent_id) ostaju netaknute
        }

        if (DB::transactionLevel() === 0) {
            throw new GroupRuleViolation(__('groups.errors.needs_transaction'));
        }

        if ($was === Organization::TYPE_HEADQUARTERS && $type !== Organization::TYPE_HEADQUARTERS && $this->childCount((int) $organization->getKey(), null, null) > 0) {
            throw new GroupRuleViolation(__('groups.errors.headquarters_has_units'));
        }

        if ($type === Organization::TYPE_HEADQUARTERS) {
            if ($organization->parent_id !== null) {
                throw new GroupRuleViolation(__('groups.errors.headquarters_no_parent'));
            }

            return;
        }

        if (! in_array($type, Organization::TYPE_UNITS, true)) {
            return;
        }

        $parentId = $organization->parent_id !== null ? $organization->parent_id : null;
        if ($parentId === null || ($organization->exists && $parentId === (int) $organization->getKey())) {
            throw new GroupRuleViolation(__('groups.errors.unit_needs_headquarters'));
        }

        $parentType = $this->lockParentType($parentId);
        if ($parentType !== Organization::TYPE_HEADQUARTERS) {
            throw new GroupRuleViolation(__('groups.errors.unit_needs_headquarters'));
        }

        $limit = $this->limitFor($type);
        $others = $this->childCount($parentId, $type, $organization->exists ? (int) $organization->getKey() : null);
        if ($others >= $limit) {
            throw new GroupRuleViolation(__('groups.errors.limit_reached', ['limit' => $limit, 'type' => __("groups.types.{$type}")]));
        }

        // D-01: plan centrale (iza zastavice `plan_entitlements`) može dozvoliti i manje od tvrde granice.
        $planKey = $type === Organization::TYPE_PHARMACY ? 'pharmacies' : 'clinics';
        try {
            app(EntitlementService::class)->assertCanAdd($parentId, $planKey, 1, $others);
        } catch (PlanLimitExceededException $e) {
            throw new GroupRuleViolation($e->getMessage(), 0, $e);
        }
    }

    /**
     * Druge aktivne organizacije iste grupacije (centrala i sestrinske jedinice) kao dozvoljen skup
     * odredišta za prenos zalihe (TG-09). Samo allow-lista kolona (id, naziv, tip, grad), nikad podaci
     * jedinice; samostalna organizacija nema druge strane pa je lista prazna.
     *
     * @return list<array{id: int, name: string, type: string, city: ?string}>
     */
    public function peers(Organization $organization): array
    {
        $root = match (true) {
            $organization->organization_type === Organization::TYPE_HEADQUARTERS => (int) $organization->getKey(),
            in_array($organization->organization_type, Organization::TYPE_UNITS, true) && $organization->parent_id !== null => $organization->parent_id,
            default => null,
        };
        if ($root === null) {
            return [];
        }

        return SystemContext::run(function () use ($root, $organization): array {
            return DB::table('organizations')
                ->whereNull('deleted_at')->where('status', 'active')
                ->where('id', '!=', $organization->getKey())
                ->where(fn ($q) => $q->where('id', $root)->orWhere('parent_id', $root))
                ->orderBy('organization_type')->orderBy('name')
                ->get(['id', 'name', 'organization_type', 'city'])
                ->map(fn ($o) => ['id' => (int) $o->id, 'name' => (string) $o->name, 'type' => (string) $o->organization_type, 'city' => $o->city])
                ->all();
        });
    }

    /** Centrala sa aktivnim jedinicama se ne brise (jedinice bi ostale bez grupe). */
    public function guardDelete(Organization $organization): void
    {
        if ($organization->isHeadquarters() && $this->childCount((int) $organization->getKey(), null, null) > 0) {
            throw new GroupRuleViolation(__('groups.errors.headquarters_has_units'));
        }
    }

    /** Tip organizacije koja je roditelj; red je zakljucan do kraja transakcije. Null kad ne postoji. */
    private function lockParentType(int $parentId): ?string
    {
        return SystemContext::run(function () use ($parentId) {
            $row = DB::selectOne(
                'SELECT organization_type FROM organizations WHERE id = ? AND deleted_at IS NULL FOR UPDATE',
                [$parentId]
            );

            return $row?->organization_type;
        });
    }

    /** Samo broj nearhiviranih jedinica; nikad sadrzaj redova. */
    private function childCount(int $parentId, ?string $type, ?int $exceptId): int
    {
        return (int) SystemContext::run(function () use ($parentId, $type, $exceptId) {
            $query = DB::table('organizations')->where('parent_id', $parentId)->whereNull('deleted_at');
            if ($type !== null) {
                $query->where('organization_type', $type);
            }
            if ($exceptId !== null) {
                $query->where('id', '!=', $exceptId);
            }

            return $query->count();
        });
    }
}
