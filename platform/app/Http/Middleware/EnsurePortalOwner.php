<?php

namespace App\Http\Middleware;

use App\Models\Owner;
use App\Support\Tenancy\OwnerContext;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Owner portal gate (A-10, A-15). Runs after `auth:portal` (guard provider = owners, so a staff
 * user's token cannot authenticate here) and checks on EVERY request that
 *   - the principal is an Owner row that is still active, not deleted and not anonymized,
 *   - the token carries the `portal` ability and the `org:<id>` claim of the owner's organization
 *     (a token minted for another organization or for a moved owner is refused),
 * and only then puts the owner id into the database context for the owner-scoped RLS policies.
 * The context is cleared when the request ends.
 */
class EnsurePortalOwner
{
    public function __construct(private readonly OwnerContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $owner = $request->user('portal');
        $token = $owner instanceof Owner ? $owner->currentAccessToken() : null;

        if (! $owner instanceof Owner
            || ! $token instanceof PersonalAccessToken
            || ! $token->can('portal')
            || ! $token->can('org:'.$owner->organization_id)
            || ! $token->can('owner:'.$owner->getKey())
            || ! $owner->is_active
            || $owner->anonymized_at !== null
            || $owner->trashed()) {
            return response()->json(['message' => 'Nemate pristup.'], 403);
        }

        $this->context->apply($owner);

        try {
            return $next($request);
        } finally {
            $this->context->clear();
        }
    }
}
