<?php

namespace App\Support\Tenancy;

use Illuminate\Support\Facades\DB;

/**
 * Explicit, narrow escape hatch from row level security.
 *
 * The runtime DB role (veterinar_app) is NOBYPASSRLS. A few flows are cross-tenant by nature:
 * public directory, public emergency intake, scheduler iteration over organizations, webhooks
 * (after signature verification) and login lookup. They run inside SystemContext::run(), which
 * switches to the BYPASSRLS role veterinar_system for the duration of the callback only.
 *
 * Rules (see docs/DEPLOYMENT.md): keep callbacks small, never return Eloquent models or rows
 * that were not explicitly allow-listed to the HTTP response, never call it from tenant staff
 * code paths. Every use is greppable on purpose.
 */
class SystemContext
{
    public static function run(callable $callback): mixed
    {
        $connection = DB::connection();

        if ($connection->getDriverName() !== 'pgsql') {
            return $callback();
        }

        $systemRole = (string) config('database.system_role', 'veterinar_system');
        $previous = (string) $connection->selectOne('select current_user as role')->role;

        if ($previous === $systemRole) {
            return $callback();
        }

        $connection->statement('SET ROLE '.self::quote($systemRole));

        try {
            return $callback();
        } finally {
            try {
                $connection->statement('SET ROLE '.self::quote($previous));
            } catch (\Throwable $e) {
                // An aborted transaction rolls the SET ROLE back with itself; the original error propagates.
                if (! $connection->transactionLevel()) {
                    throw $e;
                }
            }
        }
    }

    private static function quote(string $identifier): string
    {
        return '"'.str_replace('"', '""', $identifier).'"';
    }
}
