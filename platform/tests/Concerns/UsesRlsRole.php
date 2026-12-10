<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * Tests run on the privileged (owner) connection so fixtures are easy to create. To prove RLS
 * they switch to the unprivileged runtime role INSIDE the test transaction (SET LOCAL is
 * reverted on rollback). Never assert isolation while still on the owner connection:
 * superusers bypass RLS.
 */
trait UsesRlsRole
{
    protected function actAsAppRole(): void
    {
        // SESSION AUTHORIZATION (not just SET ROLE): the session user becomes veterinar_app, so role
        // membership rules are exercised exactly like on a real login as the app role
        // (e.g. SET ROLE veterinar_system only works through the membership grant).
        DB::statement('SET LOCAL SESSION AUTHORIZATION veterinar_app');
    }

    protected function actAsOwnerRole(): void
    {
        DB::statement('RESET SESSION AUTHORIZATION');
    }

    /** Run fixture code with full privileges, then drop back to the runtime role. */
    protected function asOwner(callable $callback): mixed
    {
        $this->actAsOwnerRole();
        try {
            return $callback();
        } finally {
            $this->actAsAppRole();
        }
    }

    protected function setDbContext(?int $organizationId, ?int $userId = null, bool $platformAdmin = false): void
    {
        DB::statement("select set_config('app.current_organization_id', ?, false)", [$organizationId !== null ? (string) $organizationId : '0']);
        DB::statement("select set_config('app.current_user_id', ?, false)", [$userId !== null ? (string) $userId : '0']);
        DB::statement("select set_config('app.is_platform_admin', ?, false)", [$platformAdmin ? 'on' : '']);
    }

    /**
     * Fixture mode for generated rows: owner privileges plus relaxed FK enforcement, so isolation
     * tests can place rows of several organizations next to each other without building each
     * model's whole object graph. Restores the runtime role afterwards.
     */
    protected function asOwnerWithoutFks(callable $callback): mixed
    {
        return $this->asOwner(function () use ($callback) {
            DB::statement('SET LOCAL session_replication_role = replica');
            try {
                return DB::transaction($callback);
            } finally {
                DB::statement('SET LOCAL session_replication_role = origin');
            }
        });
    }
}
