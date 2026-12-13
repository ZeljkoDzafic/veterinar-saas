<?php

namespace App\Support\Portal;

use App\Models\Animal;
use App\Models\Farm;
use App\Models\Owner;
use App\Support\Tenancy\SystemContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Owner web session (spec 007). Keys are namespaced `portal.*` so they can never be confused with
 * the staff guard. The session stores ONLY ids that the login proved (never a phone number once
 * logged in); the Owner row itself is re-read on every request.
 */
class PortalSession
{
    public const OWNER = 'portal.owner_id';

    public const OWNERS = 'portal.owner_ids';

    public const STARTED = 'portal.started_at';

    public const SEEN = 'portal.last_seen_at';

    public const PENDING_PHONE = 'portal.login_phone';

    /** @return array<int, Owner> active, non-anonymized owner rows (all practices) with this normalized phone */
    public function ownersByPhone(string $phone): array
    {
        return SystemContext::run(fn () => Owner::withoutGlobalScopes()
            ->whereRaw("regexp_replace(phone, '[\\s\\-()]', '', 'g') = ?", [$phone])
            ->where('is_active', true)
            ->whereNull('anonymized_at')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get()
            ->all());
    }

    /** Proven at login: remember the allowed owner rows. Regenerates the session id (fixation). */
    public function begin(Request $request, array $ownerIds): void
    {
        $session = $request->session();
        $session->forget(self::PENDING_PHONE);
        $session->regenerate();
        $session->put(self::OWNERS, array_values(array_map('intval', $ownerIds)));
        $session->put(self::STARTED, now()->getTimestamp());
        $session->put(self::SEEN, now()->getTimestamp());
        $session->forget(self::OWNER);
        if (count($ownerIds) === 1) {
            $session->put(self::OWNER, (int) $ownerIds[0]);
        }
    }

    public function select(Request $request, int $ownerId): bool
    {
        $allowed = (array) $request->session()->get(self::OWNERS, []);
        if (! in_array($ownerId, $allowed, true)) {
            return false;
        }
        $request->session()->put(self::OWNER, $ownerId);

        return true;
    }

    public function end(Request $request): void
    {
        $session = $request->session();
        $session->forget([self::OWNER, self::OWNERS, self::STARTED, self::SEEN, self::PENDING_PHONE]);
        $session->invalidate();
        $session->regenerateToken();
    }

    /** True when the authenticated session exists but no practice was chosen yet. */
    public function needsChoice(Request $request): bool
    {
        return $this->alive($request) && ! $request->session()->has(self::OWNER);
    }

    public function alive(Request $request): bool
    {
        $session = $request->session();
        $started = (int) $session->get(self::STARTED, 0);
        $seen = (int) $session->get(self::SEEN, 0);
        if ($started === 0 || $seen === 0 || ! is_array($session->get(self::OWNERS))) {
            return false;
        }
        $now = now()->getTimestamp();
        if ($now - $started > (int) config('portal.web.absolute_minutes') * 60 || $now - $seen > (int) config('portal.web.idle_minutes') * 60) {
            $this->end($request);

            return false;
        }

        return true;
    }

    /** The active owner row, or null (then the caller redirects to the login). */
    public function resolve(Request $request): ?Owner
    {
        if (! $this->alive($request)) {
            return null;
        }
        $id = (int) $request->session()->get(self::OWNER, 0);
        if ($id === 0 || ! in_array($id, (array) $request->session()->get(self::OWNERS, []), true)) {
            return null;
        }

        /** @var Owner|null $owner */
        $owner = SystemContext::run(fn () => Owner::withoutGlobalScopes()->whereKey($id)->first());
        if ($owner === null || ! $owner->is_active || $owner->anonymized_at !== null || $owner->trashed()) {
            $this->end($request);

            return null;
        }
        $request->session()->put(self::SEEN, now()->getTimestamp());

        return $owner;
    }

    /**
     * What the navigation needs: which kinds of data this owner has (personalisation instead of a
     * second app) and how many practices the same phone belongs to. Runs under the owner context.
     *
     * @return array{has_pets: bool, has_farms: bool, practices: int, practice: string|null}
     */
    public function context(Owner $owner, Request $request): array
    {
        return [
            'has_pets' => Animal::query()->where('status', 'active')->exists(),
            'has_farms' => Farm::query()->where('is_active', true)->exists(),
            'practices' => count((array) $request->session()->get(self::OWNERS, [])),
            'practice' => SystemContext::run(fn () => DB::table('organizations')->where('id', $owner->organization_id)->value('name')),
        ];
    }

    /**
     * Practice choices after the SMS step: practice name + what the owner has there (counts only).
     *
     * @return list<array{id: int, practice: string, pets: int, farms: int}>
     */
    public function choices(Request $request): array
    {
        $ids = array_map('intval', (array) $request->session()->get(self::OWNERS, []));
        if ($ids === []) {
            return [];
        }

        return SystemContext::run(function () use ($ids) {
            $rows = [];
            foreach (DB::table('owners')->whereIn('id', $ids)->orderBy('id')->get(['id', 'organization_id']) as $o) {
                $rows[] = [
                    'id' => (int) $o->id,
                    'practice' => (string) DB::table('organizations')->where('id', $o->organization_id)->value('name'),
                    'pets' => DB::table('animals')->where('owner_id', $o->id)->where('status', 'active')->whereNull('deleted_at')->count(),
                    'farms' => DB::table('farms')->where('owner_id', $o->id)->where('is_active', true)->whereNull('deleted_at')->count(),
                ];
            }

            return $rows;
        });
    }
}
