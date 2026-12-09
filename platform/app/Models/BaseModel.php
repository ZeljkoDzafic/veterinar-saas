<?php

namespace App\Models;

use App\Support\Tenancy\TenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

abstract class BaseModel extends Model
{
    use SoftDeletes;

    public function usesTenantScope(): bool
    {
        return property_exists($this, 'tenantScoped') ? (bool) $this->tenantScoped : in_array('organization_id', $this->getFillable(), true);
    }

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function ($model) {
            // Support UUID primary keys when model opts in ($incrementing=false, $keyType='string').
            if ($model->incrementing === false && $model->getKeyType() === 'string' && empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }

            if (empty($model->organization_id) && app()->bound('tenant') && $model->usesTenantScope()) {
                $tenant = app('tenant');
                $tenantId = method_exists($tenant, 'getTenantId') ? $tenant->getTenantId() : ($tenant->id ?? null);
                if ($tenantId) {
                    $model->organization_id = $tenantId;
                }
            }
        });
    }

    protected function shouldAudit(): bool
    {
        return false;
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function scopeForOrganization(Builder $query, string $organizationId): Builder
    {
        return $query->withoutGlobalScope(TenantScope::class)
            ->where($this->qualifyColumn('organization_id'), $organizationId);
    }

    public function getQualifiedOrganizationIdColumn(): string
    {
        return $this->qualifyColumn('organization_id');
    }
}
