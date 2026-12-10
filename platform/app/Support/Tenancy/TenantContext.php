<?php

namespace App\Support\Tenancy;

use App\Models\Organization;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class TenantContext
{
    protected ?Organization $tenant = null;

    protected ?string $tenantId = null;

    protected ?string $appliedTenantId = null;

    protected ?string $appliedUserId = null;

    protected bool $appliedToDatabase = false;

    public function __construct()
    {
        $this->resolve();
    }

    protected function resolve(): void
    {
        // 1. Check header (API)
        $headerTenant = request()->header('X-Organization-ID');
        if ($headerTenant) {
            $this->tenantId = (string) $headerTenant;

            return;
        }

        // 2. Check session (web)
        $sessionTenant = Session::get('current_organization_id');
        if ($sessionTenant) {
            $this->tenantId = (string) $sessionTenant;

            return;
        }

        // 3. Check authenticated user's default org (or first org)
        if (Auth::check()) {
            $user = Auth::user();
            $defaultOrg = $user->organizations()->wherePivot('is_default', true)->first()
                ?: $user->organizations()->first();
            if ($defaultOrg) {
                $this->tenantId = (string) $defaultOrg->id;
                Session::put('current_organization_id', $this->tenantId);
            }
        }
    }

    public function getTenant(): ?Organization
    {
        if ($this->tenant) {
            return $this->tenant;
        }

        // Re-resolve on each request lifecycle when session/auth becomes available.
        if (! $this->tenantId) {
            $this->resolve();
        }

        if ($this->tenantId) {
            $this->tenant = Organization::withoutGlobalScopes()->find($this->tenantId);
        }

        return $this->tenant;
    }

    public function getTenantId(): ?string
    {
        if (! $this->tenantId) {
            $this->resolve();
        }

        return $this->tenantId;
    }

    public function setTenant(Organization $organization): void
    {
        $this->tenant = $organization;
        $this->tenantId = (string) $organization->id;
        Session::put('current_organization_id', $organization->id);
        $this->appliedToDatabase = false;
        $this->applyToDatabase();
    }

    public function hasTenant(): bool
    {
        return $this->getTenant() !== null;
    }

    public function requiresTenant(): void
    {
        if (! $this->hasTenant()) {
            abort(403, 'Organization context required');
        }
    }

    /**
     * Apply tenant/user context to the current DB connection for PostgreSQL RLS.
     * Always re-applies when tenant/user changed so middleware order cannot leak/stale context.
     */
    public function applyToDatabase(): void
    {
        $tenantId = $this->getTenantId();
        $userId = Auth::id();
        $tenantKey = $tenantId ?? '';
        $userKey = $userId !== null ? (string) $userId : '';

        if ($this->appliedToDatabase && $this->appliedTenantId === $tenantKey && $this->appliedUserId === $userKey) {
            return;
        }

        $connection = DB::connection();
        if ($connection->getDriverName() !== 'pgsql') {
            $this->appliedToDatabase = true;
            $this->appliedTenantId = $tenantKey;
            $this->appliedUserId = $userKey;

            return;
        }

        // Always set both keys explicitly so a previous request/job context cannot leak.
        // Use '0' when absent: bigint-castable and matches no real row (fail-closed), while avoiding ''::bigint errors.
        $connection->statement("select set_config('app.current_organization_id', ?, false)", [$tenantKey !== '' ? $tenantKey : '0']);
        $connection->statement("select set_config('app.current_user_id', ?, false)", [$userKey !== '' ? $userKey : '0']);

        $this->appliedToDatabase = true;
        $this->appliedTenantId = $tenantKey;
        $this->appliedUserId = $userKey;
    }

    public function clearDatabaseContext(): void
    {
        $this->tenant = null;
        $this->tenantId = null;
        $this->appliedTenantId = null;
        $this->appliedUserId = null;
        $this->appliedToDatabase = false;

        $connection = DB::connection();
        if ($connection->getDriverName() !== 'pgsql') {
            return;
        }

        $connection->statement("select set_config('app.current_organization_id', '0', false)");
        $connection->statement("select set_config('app.current_user_id', '0', false)");
    }
}
