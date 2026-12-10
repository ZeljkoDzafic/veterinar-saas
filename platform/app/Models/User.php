<?php

namespace App\Models;

use App\Support\Authorization\HasPermissions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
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
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'preferences' => 'array',
        'last_login_at' => 'datetime',
    ];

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
            ->where('roles.key', $roleList)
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
