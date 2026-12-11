<?php

namespace App\Models;

use App\Support\Authorization\HasPermissions;
use App\Support\Tenancy\TenantContext;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser, HasName
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasPermissions, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'email',
        'password',
        'first_name',
        'last_name',
        'phone',
        'avatar',
        'status',
        'preferences',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'totp_secret',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'preferences' => 'array',
        'last_login_at' => 'datetime',
        'totp_secret' => 'encrypted',
        'totp_confirmed_at' => 'datetime',
    ];

    /**
     * Panel access: practice = active user with at least one active membership; platform = platform_admin.
     * Without FilamentUser every panel answers 403 outside APP_ENV=local.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        // user_organizations/user_roles are RLS-protected by user id: tell the DB who is asking.
        $tenants = app(TenantContext::class);
        $tenants->applyToDatabase();

        return match ($panel->getId()) {
            'platform' => $this->hasRole('platform_admin'),
            'practice' => $tenants->membershipOrganizationIds((int) $this->getKey()) !== [],
            default => false,
        };
    }

    /** Filament reads a `name` attribute by default; users here have first_name/last_name. */
    public function getFilamentName(): string
    {
        return $this->getFullName() !== '' ? $this->getFullName() : (string) $this->email;
    }

    public function hasTotp(): bool
    {
        return $this->totp_secret !== null && $this->totp_confirmed_at !== null;
    }

    public function organizations()
    {
        return $this->belongsToMany(Organization::class, 'user_organizations')
            ->withPivot('roles', 'permissions', 'is_default', 'joined_at', 'left_at');
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_roles')
            ->withPivot('organization_id');
    }

    public function defaultOrganization()
    {
        return $this->organizations()->wherePivot('is_default', true)->first();
    }

    public function belongsToOrganization($organization): bool
    {
        if (! $organization) {
            return false;
        }
        $orgId = $organization instanceof Organization ? $organization->id : $organization;

        return $this->organizations()->where('organizations.id', $orgId)->exists();
    }

    public function hasRoleInOrganization(string|array $roles, $organization): bool
    {
        if (! $organization) {
            return false;
        }
        $orgId = $organization instanceof Organization ? $organization->id : $organization;
        $roleList = is_array($roles) ? $roles : [$roles];

        return $this->roles()
            ->whereIn('roles.key', $roleList)
            ->where('user_roles.organization_id', $orgId)
            ->exists();
    }

    public function hasRole(string $role): bool
    {
        return $this->roles()->where('roles.key', $role)->exists();
    }

    public function hasPermission(string $permission, array $arguments = []): bool
    {
        // Check direct permissions from user_organizations pivot
        $currentOrgId = app('tenant')->id ?? null;
        if ($currentOrgId) {
            $membership = $this->organizations()
                ->where('organizations.id', $currentOrgId)
                ->first();

            if ($membership && $membership->pivot->permissions) {
                $perms = $membership->pivot->permissions;
                if (in_array($permission, $perms) || in_array('*', $perms)) {
                    return true;
                }
            }
        }

        // Check role-based permissions
        $rolePermissions = $this->getRolePermissions();

        return in_array($permission, $rolePermissions) || in_array('*', $rolePermissions);
    }

    protected function getRolePermissions(): array
    {
        $currentOrgId = app('tenant')->id ?? null;
        if (! $currentOrgId) {
            return [];
        }

        return $this->roles()
            ->where('user_roles.organization_id', $currentOrgId)
            ->with('permissions')
            ->get()
            ->flatMap->permissions
            ->unique()
            ->toArray();
    }

    public function getFullName(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function practitioner()
    {
        return $this->hasOne(Practitioner::class);
    }
}
