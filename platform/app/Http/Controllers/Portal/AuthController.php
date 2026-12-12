<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Jobs\DeliverPortalOtp;
use App\Models\Owner;
use App\Support\Audit\AuditLogger;
use App\Support\Auth\OtpStore;
use App\Support\Tenancy\TenantScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    // Identical for every outcome: unknown number, no account, inactive, and "no channel available" (spec 008).
    private const GENERIC_SENT = 'Ako postoji račun za ovaj broj, kod je poslan.';

    public function __construct(private readonly OtpStore $otp, private readonly AuditLogger $audit) {}

    /** Runs under public.system: the owner is looked up across organizations by phone. */
    public function sendOtp(Request $request): JsonResponse
    {
        $validated = $request->validate(['phone' => 'required|string|max:50', 'practice' => 'nullable|string|max:100']);
        $phone = $this->normalize($validated['phone']);
        $practice = $validated['practice'] ?? null;

        if ((bool) config('portal.otp.require_practice') && ($practice === null || $practice === '')) {
            return response()->json(['message' => 'Navedite ambulantu.', 'errors' => ['practice' => ['Navedite ambulantu.']]], 422);
        }

        $key = 'portal_otp:'.hash('sha256', $phone);
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return response()->json(['message' => 'Previše pokušaja. Pokušajte kasnije.'], 429);
        }
        RateLimiter::hit($key, 600);

        $daily = (int) config('portal.otp.daily_limit_per_phone');
        $dailyKey = 'portal_otp_day:'.hash('sha256', $phone);
        if ($daily > 0) {
            if (RateLimiter::tooManyAttempts($dailyKey, $daily)) {
                return response()->json(['message' => 'Previše pokušaja. Pokušajte kasnije.'], 429);
            }
            RateLimiter::hit($dailyKey, 86400);
        }

        // Unknown phones, owners without a portal account and inactive owners all answer identically.
        $owner = $this->findPortalOwner($phone, $practice);
        if ($owner !== null) {
            $code = $this->otp->issue('portal', $this->subject($phone, $practice));
            DeliverPortalOtp::dispatch($phone, $code, [(int) $owner->id]);
        }

        return response()->json(['message' => self::GENERIC_SENT]);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => 'required|string|max:50',
            'otp' => 'required|string|size:6',
            'practice' => 'nullable|string|max:100',
        ]);
        $phone = $this->normalize($validated['phone']);
        $practice = $validated['practice'] ?? null;

        if ((bool) config('portal.otp.require_practice') && ($practice === null || $practice === '')) {
            return response()->json(['message' => 'Navedite ambulantu.', 'errors' => ['practice' => ['Navedite ambulantu.']]], 422);
        }

        $owner = $this->findPortalOwner($phone, $practice);
        // Verify even for unknown phones so timing and message do not reveal account existence.
        $valid = $this->otp->verify('portal', $this->subject($phone, $practice), $validated['otp']);

        if ($owner === null || ! $valid) {
            $this->audit->record('portal.otp_failed', null, ['phone_hash' => hash_hmac('sha256', $phone, (string) config('app.key'))], organizationId: null, entityType: 'portal');

            return response()->json(['message' => 'Nevažeći ili istekao kod.'], 401);
        }

        // The token belongs to the OWNER row (tokenable), bound to its organization and to nothing
        // else: abilities `portal`, `org:<id>`, `owner:<id>` are re-checked on every request.
        $token = $owner->createToken(
            'portal-access',
            ['portal', 'org:'.$owner->organization_id, 'owner:'.$owner->id],
            now()->addMinutes((int) config('sanctum.expiration', 60 * 24 * 30)),
        )->plainTextToken;
        $this->audit->record('portal.otp_verified', $owner, ['owner_id' => $owner->id], organizationId: $owner->organization_id);

        return response()->json([
            'data' => [
                'token' => $token,
                'owner' => [
                    'id' => $owner->id,
                    'name' => $owner->getFullName(),
                    'preferred_language' => $owner->preferred_language,
                ],
            ],
        ]);
    }

    /**
     * Active, non-anonymized owner record with this (verified-by-SMS) phone. The phone may exist in
     * several practices; the optional `practice` slug selects one, otherwise the oldest record is
     * used (one token = one owner record = one practice; choosing among practices is a client step).
     */
    private function findPortalOwner(string $phone, ?string $practice = null): ?Owner
    {
        return Owner::withoutGlobalScope(TenantScope::class)
            ->whereRaw("regexp_replace(phone, '[\\s\\-()]', '', 'g') = ?", [$phone])
            ->where('is_active', true)
            ->whereNull('anonymized_at')
            ->when($practice !== null && $practice !== '', fn ($q) => $q->whereIn(
                'organization_id',
                DB::table('organizations')->select('id')->where('slug', $practice)->where('status', 'active'),
            ))
            ->orderBy('id')
            ->first();
    }

    private function subject(string $phone, ?string $practice): string
    {
        return $practice !== null && $practice !== '' ? $phone.'|'.$practice : $phone;
    }

    private function normalize(string $phone): string
    {
        return preg_replace('/[\s\-()]/', '', $phone) ?? $phone;
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user('portal')->currentAccessToken()->delete();

        return response()->json(['message' => 'Odjavljeni ste']);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var Owner $owner */
        $owner = $request->user('portal');

        return response()->json([
            'data' => [
                'owner' => [
                    'id' => $owner->id,
                    'name' => $owner->getFullName(),
                    'preferred_language' => $owner->preferred_language,
                    'practice' => $owner->organization?->name,
                ],
            ],
        ]);
    }
}
