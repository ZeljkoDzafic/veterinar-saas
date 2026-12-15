<?php

namespace App\Support\Deploy;

use App\Support\Audit\AuditPartitions;
use App\Support\Tenancy\SystemContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

/**
 * Release gate checks behind `php artisan deploy:check`.
 * Each check returns [bool ok, string message]; any failure blocks the release.
 */
class DeployChecker
{
    /** @return array<string, array{0: bool, 1: string}> */
    public function run(): array
    {
        return [
            'app_key' => $this->appKey(),
            'app_config' => $this->appConfig(),
            'locale' => $this->locale(),
            'database_role' => $this->databaseRole(),
            'system_role' => $this->systemRole(),
            'tenant_rls' => $this->tenantRls(),
            'rls_forced' => $this->rlsForced(),
            'rls_policies' => $this->rlsPolicies(),
            'audit_table' => $this->auditTable(),
            'audit_append_only' => $this->auditAppendOnly(),
            'audit_partitions' => $this->auditPartitions(),
            'staff_mfa' => $this->staffMfa(),
            'sanctum_expiry' => $this->sanctumExpiry(),
            'fiscalization' => $this->fiscalization(),
            'redis' => $this->redis(),
        ];
    }

    /** @return array{0: bool, 1: string} */
    public function appKey(): array
    {
        return [(string) config('app.key') !== '', 'APP_KEY must be set'];
    }

    /** @return array{0: bool, 1: string} */
    public function appConfig(): array
    {
        $production = config('app.env') === 'production';
        $ok = ! $production || config('app.debug') === false;

        return [$ok, $production ? 'APP_DEBUG must be false in production' : 'APP_ENV is not production (debug allowed)'];
    }

    /** @return array{0: bool, 1: string} */
    public function locale(): array
    {
        return [config('app.locale') === 'sr', 'Default locale must be sr (Serbian Latin), never Cyrillic'];
    }

    /** @return array{0: bool, 1: string} */
    public function databaseRole(): array
    {
        $role = DB::selectOne('SELECT rolsuper, rolbypassrls FROM pg_roles WHERE rolname = current_user');
        $ok = $role !== null && ! $role->rolsuper && ! $role->rolbypassrls;

        return [$ok, 'DB role must not be SUPERUSER or BYPASSRLS (RLS would be bypassed)'];
    }

    /**
     * The app role must be able to (and only be able to) step into the BYPASSRLS system role
     * through SystemContext; the system role must not be a login role.
     *
     * @return array{0: bool, 1: string}
     */
    public function systemRole(): array
    {
        $system = (string) config('database.system_role', 'veterinar_system');
        $role = DB::selectOne('SELECT rolbypassrls, rolcanlogin FROM pg_roles WHERE rolname = ?', [$system]);
        if ($role === null) {
            return [false, "System role {$system} is missing (run db/bootstrap.sql)"];
        }
        if ($role->rolcanlogin) {
            return [false, "System role {$system} must be NOLOGIN"];
        }

        try {
            DB::transaction(fn () => SystemContext::run(fn () => true));
        } catch (\Throwable $e) {
            return [false, "App role cannot SET ROLE {$system} (GRANT {$system} TO app role WITH SET TRUE)"];
        }

        return [true, 'System role present, NOLOGIN, reachable through SystemContext'];
    }

    /** @return array{0: bool, 1: string} */
    public function rlsForced(): array
    {
        $rows = DB::select("SELECT relname FROM pg_class WHERE relkind IN ('r', 'p') AND NOT relispartition AND relnamespace = 'public'::regnamespace AND relrowsecurity AND NOT relforcerowsecurity");
        $names = array_map(fn ($r) => $r->relname, $rows);

        return [$names === [], $names === [] ? 'FORCE ROW LEVEL SECURITY on every RLS table' : 'RLS not forced on: '.implode(', ', $names)];
    }

    /** @return array{0: bool, 1: string} */
    public function rlsPolicies(): array
    {
        $rows = DB::select("SELECT t.tablename FROM pg_tables t WHERE t.schemaname = 'public' AND t.rowsecurity AND NOT EXISTS (SELECT 1 FROM pg_class pc WHERE pc.relnamespace = 'public'::regnamespace AND pc.relname = t.tablename AND pc.relispartition) AND NOT EXISTS (SELECT 1 FROM pg_policies p WHERE p.schemaname = 'public' AND p.tablename = t.tablename)");
        $names = array_map(fn ($r) => $r->tablename, $rows);

        return [$names === [], $names === [] ? 'Every RLS table has a policy' : 'RLS tables without policy: '.implode(', ', $names)];
    }

    /** @return array{0: bool, 1: string} */
    public function auditAppendOnly(): array
    {
        $trigger = DB::selectOne("SELECT 1 AS ok FROM pg_trigger WHERE tgname = 'audit_logs_append_only' AND NOT tgisinternal") !== null;
        $privileges = DB::selectOne("SELECT has_table_privilege(current_user, 'audit_logs', 'UPDATE') OR has_table_privilege(current_user, 'audit_logs', 'DELETE') AS can_mutate")->can_mutate;

        return [
            $trigger && ! $privileges,
            $trigger && ! $privileges ? 'audit_logs is append-only (trigger + no UPDATE/DELETE privilege)' : 'audit_logs must have the append-only trigger and the app role must lack UPDATE/DELETE',
        ];
    }

    /**
     * audit_logs must be partitioned by month, this month and the next must exist (the scheduler
     * keeps them ahead), the DEFAULT partition must be empty and the app role must have no
     * privilege on any partition (direct access would bypass the parent's RLS).
     *
     * @return array{0: bool, 1: string}
     */
    public function auditPartitions(): array
    {
        $partitions = app(AuditPartitions::class);
        if (! $partitions->isPartitioned()) {
            return [false, 'audit_logs must be partitioned by month (migration 0032)'];
        }

        $missing = $partitions->missing(1);
        if ($missing !== []) {
            return [false, 'Missing audit partitions: '.implode(', ', $missing).' (run php artisan audit:partitions; is the scheduler running?)'];
        }

        $default = $partitions->defaultRows();
        if ($default > 0) {
            return [false, "audit_logs_default holds {$default} row(s): move them and create the missing month"];
        }

        $exposed = DB::selectOne("SELECT count(*) AS n FROM pg_inherits i JOIN pg_class c ON c.oid = i.inhrelid
            WHERE i.inhparent = to_regclass('public.audit_logs') AND has_table_privilege(current_user, c.oid, 'SELECT,INSERT,UPDATE,DELETE')")->n;
        if ((int) $exposed > 0) {
            return [false, "{$exposed} audit partition(s) are directly accessible to the app role (REVOKE ALL on partitions)"];
        }

        return [true, 'audit_logs is partitioned by month, current and next month exist, default partition is empty'];
    }

    /** @return array{0: bool, 1: string} */
    public function staffMfa(): array
    {
        $production = config('app.env') === 'production';

        return [! $production || config('auth.staff_mfa.required') === true, $production ? 'Staff MFA must be required in production (STAFF_MFA_REQUIRED=true)' : 'Staff MFA not enforced outside production'];
    }

    /** @return array{0: bool, 1: string} */
    public function tenantRls(): array
    {
        $rows = DB::select("
            SELECT c.table_name FROM information_schema.columns c
            JOIN pg_tables t ON t.tablename = c.table_name AND t.schemaname = 'public'
            WHERE c.table_schema = 'public' AND c.column_name = 'organization_id' AND NOT t.rowsecurity
            AND NOT EXISTS (SELECT 1 FROM pg_class pc WHERE pc.relnamespace = 'public'::regnamespace AND pc.relname = c.table_name AND pc.relispartition)
        ");
        $names = array_map(fn ($r) => $r->table_name, $rows);

        return [$names === [], $names === [] ? 'Every tenant table has RLS' : 'Tenant tables without RLS: '.implode(', ', $names)];
    }

    /** @return array{0: bool, 1: string} */
    public function auditTable(): array
    {
        $exists = DB::selectOne("SELECT to_regclass('public.audit_logs') AS t")?->t !== null;

        return [$exists, 'audit_logs table must exist'];
    }

    /** @return array{0: bool, 1: string} */
    public function sanctumExpiry(): array
    {
        return [(int) config('sanctum.expiration') > 0, 'Sanctum tokens must expire'];
    }

    /** @return array{0: bool, 1: string} */
    public function fiscalization(): array
    {
        $bad = [];
        foreach ((array) config('fiscalization.jurisdictions', []) as $key => $cfg) {
            // Only `rs` (Republika Srpska, OFS) has an integration; any other jurisdiction enabled means a config that would claim fiscalisation it cannot do.
            if ((bool) ($cfg['enabled'] ?? false) && ! (bool) ($cfg['integrated'] ?? false)) {
                $bad[] = $key;
            }
        }

        return [
            config('fiscalization.fail_closed') === true && $bad === [],
            $bad === [] ? 'Fiscalization fail-closed; only the OFS integration (rs) can be enabled, per organization in fiscal_settings' : 'Enabled without an integration: '.implode(', ', $bad),
        ];
    }

    /** @return array{0: bool, 1: string} */
    public function redis(): array
    {
        $uses = in_array('redis', [config('queue.default'), config('cache.default'), config('session.driver')], true);
        if (! $uses) {
            return [true, 'Redis not in use'];
        }
        try {
            Redis::ping();

            return [true, 'Redis reachable'];
        } catch (\Throwable $e) {
            return [false, 'Redis unreachable: '.$e->getMessage()];
        }
    }
}
