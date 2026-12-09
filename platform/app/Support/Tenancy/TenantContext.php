<?php

namespace App\Support\Tenancy;

use App\Models\Organization;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class TenantContext
{
    protected ?Organization $tenant = null;

    protected ?string $tenantId = null;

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
        return $this->tenantId;
    }

    public function setTenant(Organization $organization): void
    {
        $this->tenant = $organization;
        $this->tenantId = $organization->id;
        Session::put('current_organization_id', $organization->id);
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
}
