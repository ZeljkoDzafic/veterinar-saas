<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * Tests run on the privileged (owner) connection so fixtures are easy to create. To prove RLS
 * they switch to the unprivileged runtime role INSIDE the test transaction (SET LOCAL ROLE is
 * reverted on rollback). Never assert isolation while still on the owner connection:
 * superusers bypass RLS.
 */
trait UsesRlsRole
{
    protected function actAsAppRole(): void
    {
        DB::statement('SET LOCAL ROLE veterinar_app');
    }

    protected function actAsOwnerRole(): void
    {
        DB::statement('RESET ROLE');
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
}
