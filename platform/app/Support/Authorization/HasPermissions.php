<?php

namespace App\Support\Authorization;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

trait HasPermissions
{
    use HandlesAuthorization;

    protected function getPermissionKey(string $action, string $resource): string
    {
        return "{$resource}.{$action}";
    }

    /**
     * Keep compatibility with Laravel's Authorizable::can($abilities, $arguments = []).
     * Also supports legacy can('action','resource') used in this codebase.
     */
    public function can($abilities, $arguments = []): bool
    {
        // Legacy signature: can('create', 'clinical_record')
        if (is_string($abilities) && is_string($arguments)) {
            $resource = $arguments;
            $arguments = func_num_args() > 2 ? func_get_arg(2) : [];
            $permission = $this->getPermissionKey($abilities, $resource);

            if ($this instanceof User && method_exists($this, 'hasRole') && $this->hasRole('platform_admin')) {
                return true;
            }

            return $this->hasPermission($permission, is_array($arguments) ? $arguments : []);
        }

        // Standard Laravel behaviour (abilities can be string/iterable/UnitEnum)
        return parent::can($abilities, $arguments);
    }

    public function cannot($abilities, $arguments = []): bool
    {
        return ! $this->can($abilities, $arguments);
    }
}
