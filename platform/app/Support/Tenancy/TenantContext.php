<?php

namespace App\Support\Tenancy;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

/**
 * Single source of truth for "which organization is this unit of work running for".
 *
 * Tenant derivation (A-01, AUDIT-2026-12 S2): the active organization comes ONLY from the
 * authenticated user's memberships (user_organizations). The X-Organization-ID header and any
 * request input are never consulted. A session value is honoured only if it still matches one
 * of the user's memberships, otherwise the default membership is used.
 *
 * Unauthenticated work (public routes, jobs, commands) must set the tenant explicitly via
 * setTenant()/runAs(); with no tenant set, the database context is '0' which matches no row
 * under the fail-closed RLS policies (A-02).
 */
class TenantContext
{
    protected ?Organization $tenant = null;

    protected ?string $tenantId = null;

    protected bool $explicit = false;

    protected bool $platformAdmin = false;

    protected ?string $appliedTenantId = null;

    protected ?string $appliedUserId = null;

    protected bool $appliedPlatform = false;

    protected bool $appliedToDatabase = false;

    protected bool $resolving = false;

    /** Resolve lazily from the authenticated user's memberships when nothing was set explicitly. */
    protected function resolve(): void
    {
        if ($this->tenantId !== null || $this->explicit || $this->resolving) {
            return;
        }

        $this->resolving = true;
        try {
            $userId = $this->authenticatedUserId();
            if ($userId === null) {
                return;
            }

            // user_organizations is RLS-protected by user id: make the DB aware of who is asking first.
            $this->applyToDatabase();

            $orgIds = $this->membershipOrganizationIds($userId);
            if ($orgIds === []) {
                return;
            }

            $sessionOrg = Session::get('current_organization_id');
            $chosen = ($sessionOrg !== null && in_array((int) $sessionOrg, $orgIds, true))
                ? (int) $sessionOrg
                : $orgIds[0];

            $this->tenantId = (string) $chosen;
            if (Session::isStarted()) {
                Session::put('current_organization_id', $chosen);
            }

            // The DB context must follow the resolved tenant immediately (e.g. audit rows written
            // by an auth event before any middleware ran would otherwise violate RLS WITH CHECK).
            $this->appliedToDatabase = false;
            $this->applyToDatabase();
        } finally {
            $this->resolving = false;
        }
    }

    /**
     * Id of the authenticated STAFF user, or null. Only a `User` counts: the default guard can be
     * switched to the owner-portal guard whose principal is an Owner row, and an owner id must
     * never be mistaken for a user id (it would select another person's memberships and RLS rows).
     */
    public function authenticatedUserId(): ?int
    {
        $user = Auth::user();

        return $user instanceof User ? (int) $user->getAuthIdentifier() : null;
    }

    /**
     * Organizations the user is an active member of; the default membership first.
     *
     * @return list<int>
     */
    public function membershipOrganizationIds(int $userId): array
    {
        $rows = DB::table('user_organizations as uo')
            ->join('organizations as o', 'o.id', '=', 'uo.organization_id')
            ->where('uo.user_id', $userId)
            ->whereNull('uo.left_at')
            ->whereNull('o.deleted_at')
            ->whereIn('o.status', ['active', 'pending'])
            ->orderByDesc('uo.is_default')
            ->orderBy('uo.id')
            ->pluck('uo.organization_id');

        return $rows->map(fn ($v) => (int) $v)->all();
    }

    public function getTenant(): ?Organization
    {
        $id = $this->getTenantId();
        if ($id === null) {
            return null;
        }

        if ($this->tenant !== null && (string) $this->tenant->getKey() === $id) {
            return $this->tenant;
        }

        $this->applyToDatabase();

        return $this->tenant = Organization::query()->find($id);
    }

    public function getTenantId(): ?string
    {
        $this->resolve();

        return $this->tenantId;
    }

    /**
     * Property-style access (`app('tenant')->id`) used throughout the code base.
     */
    public function __get(string $name): mixed
    {
        return $name === 'id' ? $this->getTenantId() : null;
    }

    public function __isset(string $name): bool
    {
        return $name === 'id' && $this->getTenantId() !== null;
    }

    /**
     * Explicitly set the tenant for trusted callers (public slug resolution, jobs, commands,
     * seeders, tests). HTTP staff requests go through EnsureOrganizationAccess, which checks
     * membership before calling this.
     */
    public function setTenant(Organization $organization): void
    {
        $this->tenant = $organization;
        $this->tenantId = (string) $organization->getKey();
        $this->explicit = true;
        if (Session::isStarted()) {
            Session::put('current_organization_id', $organization->getKey());
        }
        $this->appliedToDatabase = false;
        $this->applyToDatabase();
    }

    /**
     * Switch to another organization the authenticated user belongs to.
     * Returns false for non-members and nonexistent ids alike (callers answer a uniform 404).
     */
    public function switchTo(int $organizationId): bool
    {
        $userId = $this->authenticatedUserId();
        if ($userId === null) {
            return false;
        }

        $this->applyToDatabase();
        if (! in_array($organizationId, $this->membershipOrganizationIds($userId), true)) {
            return false;
        }

        $this->tenant = null;
        $this->tenantId = (string) $organizationId;
        $this->explicit = false;
        Session::put('current_organization_id', $organizationId);
        $this->appliedToDatabase = false;
        $this->applyToDatabase();

        return true;
    }

    /** Run a callback for an organization and restore the previous context afterwards. */
    public function runAs(Organization|int|string $organization, callable $callback): mixed
    {
        $previous = [$this->tenant, $this->tenantId, $this->explicit];

        if (! $organization instanceof Organization) {
            $organization = SystemContext::run(fn () => Organization::query()->findOrFail($organization));
        }

        $this->setTenant($organization);

        try {
            return $callback();
        } finally {
            [$this->tenant, $this->tenantId, $this->explicit] = $previous;
            $this->appliedToDatabase = false;
            $this->applyToDatabase();
        }
    }

    public function markPlatformAdmin(bool $value = true): void
    {
        $this->platformAdmin = $value;
        $this->appliedToDatabase = false;
        $this->applyToDatabase();
    }

    public function hasTenant(): bool
    {
        return $this->getTenantId() !== null && $this->getTenant() !== null;
    }

    public function requiresTenant(): void
    {
        if (! $this->hasTenant()) {
            abort(404);
        }
    }

    /**
     * Push tenant/user/platform context into PostgreSQL for RLS. Re-applies whenever it changed,
     * so middleware order cannot leave a stale context behind.
     */
    public function applyToDatabase(): void
    {
        $tenantKey = $this->tenantId ?? '';
        $userId = $this->authenticatedUserId();
        $userKey = $userId !== null ? (string) $userId : '';

        if ($this->appliedToDatabase
            && $this->appliedTenantId === $tenantKey
            && $this->appliedUserId === $userKey
            && $this->appliedPlatform === $this->platformAdmin) {
            return;
        }

        $this->appliedToDatabase = true;
        $this->appliedTenantId = $tenantKey;
        $this->appliedUserId = $userKey;
        $this->appliedPlatform = $this->platformAdmin;

        $connection = DB::connection();
        if ($connection->getDriverName() !== 'pgsql') {
            return;
        }

        // '0' matches no row and is bigint-castable: fail-closed without cast errors.
        $connection->statement("select set_config('app.current_organization_id', ?, false)", [$tenantKey !== '' ? $tenantKey : '0']);
        $connection->statement("select set_config('app.current_user_id', ?, false)", [$userKey !== '' ? $userKey : '0']);
        $connection->statement("select set_config('app.is_platform_admin', ?, false)", [$this->platformAdmin ? 'on' : '']);
    }

    public function clearDatabaseContext(): void
    {
        $this->tenant = null;
        $this->tenantId = null;
        $this->explicit = false;
        $this->platformAdmin = false;
        $this->appliedTenantId = null;
        $this->appliedUserId = null;
        $this->appliedPlatform = false;
        $this->appliedToDatabase = false;

        $connection = DB::connection();
        if ($connection->getDriverName() !== 'pgsql') {
            return;
        }

        $connection->statement("select set_config('app.current_organization_id', '0', false)");
        $connection->statement("select set_config('app.current_user_id', '0', false)");
        $connection->statement("select set_config('app.is_platform_admin', '', false)");
        // The owner portal context never outlives the unit of work it was set for (A-10).
        $connection->statement("select set_config('app.current_owner_id', '0', false)");
    }
}
