<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Jobs\SendOtpSms;
use App\Models\Owner;
use App\Support\Audit\AuditLogger;
use App\Support\Auth\OtpStore;
use App\Support\Tenancy\TenantScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    private const GENERIC_SENT = 'Ako postoji račun za ovaj broj, kod je poslan.';

    public function __construct(private readonly OtpStore $otp, private readonly AuditLogger $audit) {}

    /** Runs under public.system: the owner is looked up across organizations by phone. */
    public function sendOtp(Request $request): JsonResponse
    {
        $validated = $request->validate(['phone' => 'required|string|max:50']);
        $phone = $this->normalize($validated['phone']);

        $key = 'portal_otp:'.hash('sha256', $phone);
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return response()->json(['message' => 'Previše pokušaja. Pokušajte kasnije.'], 429);
        }
        RateLimiter::hit($key, 600);

        // Unknown phones, owners without a portal account and inactive owners all answer identically.
        $owner = $this->findPortalOwner($phone);
        if ($owner !== null) {
            $code = $this->otp->issue('portal', $phone);
            SendOtpSms::dispatch($phone, $code);
        }

        return response()->json(['message' => self::GENERIC_SENT]);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => 'required|string|max:50',
            'otp' => 'required|string|size:6',
        ]);
        $phone = $this->normalize($validated['phone']);

        $owner = $this->findPortalOwner($phone);
        // Verify even for unknown phones so timing and message do not reveal account existence.
        $valid = $this->otp->verify('portal', $phone, $validated['otp']);

        if ($owner === null || ! $valid) {
            $this->audit->record('portal.otp_failed', null, ['phone_hash' => hash_hmac('sha256', $phone, (string) config('app.key'))], organizationId: null, entityType: 'portal');

            return response()->json(['message' => 'Nevažeći ili istekao kod.'], 401);
        }

        $token = $owner->user->createToken('portal-access', ['portal'])->plainTextToken;
        $this->audit->record('portal.otp_verified', null, [], organizationId: null, userId: $owner->user_id, entityType: 'portal');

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

    private function findPortalOwner(string $phone): ?Owner
    {
        return Owner::withoutGlobalScope(TenantScope::class)
            ->where('phone', $phone)
            ->where('is_active', true)
            ->whereNotNull('user_id')
            ->with('user')
            ->first();
    }

    private function normalize(string $phone): string
    {
        return preg_replace('/[\s\-()]/', '', $phone) ?? $phone;
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Odjavljeni ste']);
    }

    public function me(Request $request): JsonResponse
    {
        $owner = $request->user('portal')->owner;

        return response()->json([
            'data' => [
                'owner' => $owner->load('animals'),
            ],
        ]);
    }
}
