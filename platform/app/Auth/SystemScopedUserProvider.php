<?php

namespace App\Auth;

use App\Support\Tenancy\SystemContext;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Looking up WHO is signing in / holding a session necessarily happens before any tenant or user
 * context exists, so under row level security it can only be done with the system role. The
 * lookup returns exactly the authenticated identity row, nothing tenant-scoped; everything
 * after authentication runs under the tenant context derived from the user's memberships.
 */
class SystemScopedUserProvider extends EloquentUserProvider
{
    public function retrieveById($identifier): ?Authenticatable
    {
        return SystemContext::run(fn () => parent::retrieveById($identifier));
    }

    public function retrieveByToken($identifier, $token): ?Authenticatable
    {
        return SystemContext::run(fn () => parent::retrieveByToken($identifier, $token));
    }

    public function updateRememberToken(Authenticatable $user, $token): void
    {
        SystemContext::run(fn () => parent::updateRememberToken($user, $token));
    }

    public function retrieveByCredentials(array $credentials): ?Authenticatable
    {
        return SystemContext::run(fn () => parent::retrieveByCredentials($credentials));
    }

    public function rehashPasswordIfRequired(Authenticatable $user, array $credentials, bool $force = false): void
    {
        SystemContext::run(fn () => parent::rehashPasswordIfRequired($user, $credentials, $force));
    }
}
