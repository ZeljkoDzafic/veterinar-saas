<?php

namespace App\Models;

use App\Support\Tenancy\SystemContext;
use Laravel\Sanctum\PersonalAccessToken as SanctumToken;

/**
 * Resolving the token owner happens before any tenant context exists (same reasoning as
 * App\Auth\SystemScopedUserProvider): load the owning user with the system role, nothing else.
 */
class PersonalAccessToken extends SanctumToken
{
    protected function getRelationshipFromMethod($method)
    {
        if ($method === 'tokenable') {
            return SystemContext::run(fn () => parent::getRelationshipFromMethod($method));
        }

        return parent::getRelationshipFromMethod($method);
    }
}
