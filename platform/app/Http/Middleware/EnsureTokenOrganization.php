<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use App\Models\User;
use App\Support\Auth\OrganizationTokens;
use App\Support\Tenancy\SystemContext;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tenant for staff API tokens (A-15). Runs after `auth:api` (guard provider = users, so an owner's
 * portal token is refused). The tenant is the organization claim of the TOKEN (`org:<id>`),
 * accepted only while the user is still an active member of it; `X-Organization-ID` and any
 * request input are never consulted (same rule as A-01). A token without exactly one org claim,
 * a session-authenticated request, or a lapsed membership is a uniform 403.
 */
class EnsureTokenOrganization
{
    public function __construct(
        private readonly TenantContext $tenants,
        private readonly OrganizationTokens $tokens,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('api');
        $token = $user instanceof User ? $user->currentAccessToken() : null;

        if (! $user instanceof User || ! $token instanceof PersonalAccessToken) {
            return $this->denied();
        }

        $claims = array_values(array_filter(
            (array) $token->abilities,
            fn ($ability) => is_string($ability) && str_starts_with($ability, 'org:'),
        ));

        if (count($claims) !== 1 || ! ctype_digit(substr($claims[0], 4))) {
            return $this->denied();
        }

        $organizationId = (int) substr($claims[0], 4);
        if (! $this->tokens->isActiveMember((int) $user->getKey(), $organizationId)) {
            return $this->denied();
        }

        $organization = SystemContext::run(fn () => Organization::query()->find($organizationId));
        if ($organization === null) {
            return $this->denied();
        }

        $this->tenants->setTenant($organization);

        try {
            return $next($request);
        } finally {
            $this->tenants->clearDatabaseContext();
        }
    }

    private function denied(): Response
    {
        return response()->json(['message' => 'Nemate pristup.'], 403);
    }
}
