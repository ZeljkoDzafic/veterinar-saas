<?php

namespace App\Support\Deploy;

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
            'tenant_rls' => $this->tenantRls(),
            'audit_table' => $this->auditTable(),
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

    /** @return array{0: bool, 1: string} */
    public function tenantRls(): array
    {
        $rows = DB::select("
            SELECT c.table_name FROM information_schema.columns c
            JOIN pg_tables t ON t.tablename = c.table_name AND t.schemaname = 'public'
            WHERE c.table_schema = 'public' AND c.column_name = 'organization_id' AND NOT t.rowsecurity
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
            $enabled = (bool) ($cfg['enabled'] ?? false);
            $incomplete = empty($cfg['cert']) || empty($cfg['key']) || (bool) ($cfg['test_mode'] ?? true);
            if ($enabled && $incomplete) {
                $bad[] = $key;
            }
        }

        return [
            config('fiscalization.fail_closed') === true && $bad === [],
            $bad === [] ? 'Fiscalization fail-closed; no jurisdiction enabled without certificate and live mode' : 'Enabled without cert/live mode: '.implode(', ', $bad),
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
