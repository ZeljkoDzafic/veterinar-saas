<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Jobs\SendOtpSms;
use App\Models\Owner;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function sendOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => 'required|string|max:50',
        ]);

        $key = 'portal_otp:'.$validated['phone'];

        if (RateLimiter::tooManyAttempts($key, 3)) {
            return response()->json([
                'message' => 'Previše pokušaja. Pokušajte ponovo za '.RateLimiter::availableIn($key).' sekundi.',
            ], 429);
        }

        $owner = Owner::where('phone', $validated['phone'])
            ->where('is_active', true)
            ->first();

        if (! $owner) {
            // Don't reveal if phone exists
            return response()->json([
                'message' => 'Ako postoji račun za ovaj broj, OTP je poslan.',
            ]);
        }

        $otp = random_int(100000, 999999);
        $owner->update([
            'preferences' => array_merge($owner->preferences ?? [], [
                'otp_code' => $otp,
                'otp_expires_at' => now()->addMinutes(10)->toIso8601String(),
            ]),
        ]);

        // Send via SMS/WhatsApp - queue job
        SendOtpSms::dispatch($owner->phone, $otp);

        RateLimiter::hit($key, 600); // 10 minutes

        return response()->json([
            'message' => 'Ako postoji račun za ovaj broj, OTP je poslan.',
        ]);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => 'required|string|max:50',
            'otp' => 'required|string|size:6',
        ]);

        $owner = Owner::where('phone', $validated['phone'])
            ->where('is_active', true)
            ->first();

        if (! $owner) {
            return response()->json(['message' => 'Nevažeći OTP'], 401);
        }

        $storedOtp = $owner->preferences['otp_code'] ?? null;
        $expiresAt = $owner->preferences['otp_expires_at'] ?? null;

        if (! $storedOtp || ! $expiresAt || now()->gt(Carbon::parse($expiresAt))) {
            return response()->json(['message' => 'OTP je istekao'], 401);
        }

        if ($storedOtp !== $validated['otp']) {
            return response()->json(['message' => 'Nevažeći OTP'], 401);
        }

        // Clear OTP
        $prefs = $owner->preferences;
        unset($prefs['otp_code'], $prefs['otp_expires_at']);
        $owner->update(['preferences' => $prefs]);

        // Create Sanctum token
        $token = $owner->user->createToken('portal-access', ['portal'])->plainTextToken;

        return response()->json([
            'data' => [
                'token' => $token,
                'owner' => [
                    'id' => $owner->id,
                    'name' => $owner->getFullName(),
                    'email' => $owner->email,
                    'phone' => $owner->phone,
                    'preferred_language' => $owner->preferred_language,
                ],
                'animals' => $owner->animals()->where('status', 'active')->get(['id', 'name', 'species_id', 'breed_id']),
            ],
        ]);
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
