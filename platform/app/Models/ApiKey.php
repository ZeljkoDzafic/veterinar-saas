<?php

namespace App\Models;

use Illuminate\Support\Carbon;

/**
 * API ključ ambulante. U bazi je samo SHA-256 tajne; tajna se prikazuje jednom pri izdavanju.
 *
 * @property int $id
 * @property int $organization_id
 * @property string $name
 * @property string $prefix
 * @property string $key_hash
 * @property list<string> $scopes
 * @property int $rate_limit_per_minute
 * @property Carbon $expires_at
 * @property Carbon|null $last_used_at
 * @property Carbon|null $revoked_at
 */
class ApiKey extends BaseModel
{
    public $timestamps = false;

    protected $table = 'api_keys';

    protected $hidden = ['key_hash'];

    protected $fillable = [
        'organization_id', 'name', 'prefix', 'key_hash', 'scopes', 'rate_limit_per_minute',
        'expires_at', 'last_used_at', 'revoked_at', 'created_by_user_id', 'rotated_from_id', 'created_at',
    ];

    protected $casts = [
        'scopes' => 'array',
        'rate_limit_per_minute' => 'integer',
        'expires_at' => 'datetime',
        'last_used_at' => 'datetime',
        'revoked_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function isActive(?Carbon $now = null): bool
    {
        $now ??= now();

        return $this->revoked_at === null && $this->expires_at->greaterThan($now);
    }

    public function hasScope(string $scope): bool
    {
        return in_array($scope, $this->scopes, true);
    }
}
