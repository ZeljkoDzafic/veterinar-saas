<?php

namespace App\Support\Tenancy;

use App\Models\Owner;
use Illuminate\Support\Facades\DB;

/**
 * Database context of the owner portal (A-10). A portal request carries NO organization context:
 * the only thing the database is told is WHICH owner is asking (`app.current_owner_id`), and the
 * owner-scoped RLS policies (migration 0031) then expose exactly that owner's rows.
 *
 * It is applied by the `portal.owner` middleware strictly after the token, its abilities and the
 * owner row were verified, and cleared again when the request ends (long-lived workers).
 */
class OwnerContext
{
    private ?int $ownerId = null;

    public function apply(Owner $owner): void
    {
        $this->ownerId = (int) $owner->getKey();
        $this->set((string) $this->ownerId);
    }

    public function currentId(): ?int
    {
        return $this->ownerId;
    }

    public function clear(): void
    {
        $this->ownerId = null;
        $this->set('0');
    }

    private function set(string $value): void
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'pgsql') {
            return;
        }

        $connection->statement("select set_config('app.current_owner_id', ?, false)", [$value]);
    }
}
