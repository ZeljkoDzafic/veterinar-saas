<?php

namespace App\Support\Auth;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * One-time codes for portal login (SMS) and staff MFA (email) (A-04, A-06).
 *
 * - the code is stored only as a bcrypt hash (never in owners.preferences, never plaintext);
 * - it expires after $ttlMinutes (cache TTL);
 * - the number of verification attempts is capped; the counter is incremented BEFORE the
 *   comparison so parallel guesses cannot beat the limit;
 * - a successful verification consumes the code.
 */
class OtpStore
{
    public const MAX_ATTEMPTS = 5;

    /** Returns the plaintext code exactly once, to be delivered to the user; it is not retrievable later. */
    public function issue(string $scope, string $subject, int $ttlMinutes = 10): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expires = now()->addMinutes($ttlMinutes);

        Cache::put($this->key($scope, $subject), Hash::make($code), $expires);
        Cache::put($this->attemptsKey($scope, $subject), 0, $expires);

        return $code;
    }

    public function verify(string $scope, string $subject, string $code): bool
    {
        $hash = Cache::get($this->key($scope, $subject));
        if (! is_string($hash)) {
            return false;
        }

        $attempts = Cache::increment($this->attemptsKey($scope, $subject));
        if ($attempts === false || $attempts > self::MAX_ATTEMPTS) {
            $this->forget($scope, $subject);

            return false;
        }

        if (! Hash::check($code, $hash)) {
            return false;
        }

        $this->forget($scope, $subject);

        return true;
    }

    public function forget(string $scope, string $subject): void
    {
        Cache::forget($this->key($scope, $subject));
        Cache::forget($this->attemptsKey($scope, $subject));
    }

    private function key(string $scope, string $subject): string
    {
        return 'otp:'.$scope.':'.hash('sha256', $subject);
    }

    private function attemptsKey(string $scope, string $subject): string
    {
        return $this->key($scope, $subject).':attempts';
    }
}
