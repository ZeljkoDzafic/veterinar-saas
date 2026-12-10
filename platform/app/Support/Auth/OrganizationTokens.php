<?php

namespace App\Support\Auth;

use App\Models\User;
use App\Support\Tenancy\SystemContext;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Laravel\Sanctum\NewAccessToken;

/**
 * Issues staff API tokens bound to ONE organization (A-15, AUDIT S7). A token carries the claim
 * `org:<id>` plus an explicit list of abilities, never the wildcard; the `token.org` middleware
 * re-checks the claim and the user's membership on EVERY request, so a token cannot be used for
 * another organization, and it stops working the moment the membership ends.
 */
class OrganizationTokens
{
    /** @param  list<string>  $abilities  e.g. ['appointments:read']; the wildcard is refused */
    public function issue(User $user, int $organizationId, array $abilities, ?DateTimeInterface $expiresAt = null, string $name = 'api'): NewAccessToken
    {
        if ($abilities === [] || in_array('*', $abilities, true)) {
            throw new InvalidArgumentException('A token needs an explicit, non-wildcard list of abilities.');
        }

        foreach ($abilities as $ability) {
            if (str_starts_with($ability, 'org:') || str_starts_with($ability, 'owner:') || $ability === 'portal') {
                throw new InvalidArgumentException('Reserved ability name: '.$ability);
            }
        }

        if (! $this->isActiveMember((int) $user->getKey(), $organizationId)) {
            throw new InvalidArgumentException('The user is not an active member of that organization.');
        }

        return $user->createToken(
            $name,
            array_merge(['org:'.$organizationId], array_values($abilities)),
            $expiresAt ?? now()->addMinutes((int) config('sanctum.expiration', 60 * 24 * 30)),
        );
    }

    /** Active, non-ended membership of an active organization (read with the system scope: identity check). */
    public function isActiveMember(int $userId, int $organizationId): bool
    {
        return SystemContext::run(fn () => DB::table('user_organizations as uo')
            ->join('organizations as o', 'o.id', '=', 'uo.organization_id')
            ->where('uo.user_id', $userId)
            ->where('uo.organization_id', $organizationId)
            ->whereNull('uo.left_at')
            ->whereNull('o.deleted_at')
            ->whereIn('o.status', ['active', 'pending'])
            ->exists());
    }
}
