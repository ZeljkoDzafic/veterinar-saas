<?php

namespace App\Support\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (! app()->bound('tenant')) {
            return;
        }

        $tenant = app('tenant');
        $tenantId = method_exists($tenant, 'getTenantId') ? $tenant->getTenantId() : ($tenant->id ?? null);
        if (! $tenantId) {
            return;
        }

        if (! $this->modelHasOrganizationColumn($model)) {
            return;
        }

        $column = $model->qualifyColumn('organization_id');
        $builder->where($column, $tenantId);
    }

    protected function modelHasOrganizationColumn(Model $model): bool
    {
        static $cache = [];
        $table = $model->getTable();
        if (array_key_exists($table, $cache)) {
            return $cache[$table];
        }

        return $cache[$table] = in_array('organization_id', $model->getFillable(), true)
            || $model->getConnection()->getSchemaBuilder()->hasColumn($table, 'organization_id');
    }

    public function extend(Builder $builder): void
    {
        $builder->macro('withoutTenant', function (Builder $builder) {
            return $builder->withoutGlobalScope(static::class);
        });

        $builder->macro('forTenant', function (Builder $builder, string $tenantId) {
            return $builder->withoutGlobalScope(static::class)
                ->where($builder->getModel()->qualifyColumn('organization_id'), $tenantId);
        });
    }
}
