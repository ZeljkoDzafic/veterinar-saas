<?php

namespace Tests\Concerns;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Portal login/booking tests share one phone number and rate-limit keys derived from it
 * (per 10 minutes, per day, per verification). Counters live in the cache, so a test must
 * never see another test's hits, and it must not depend on the wall clock either (a run that
 * straddles midnight or a slow machine would change "tomorrow" and the throttle windows).
 *
 * Call {@see isolateThrottleAndClock()} right after parent::setUp().
 */
trait DeterministicThrottle
{
    protected function isolateThrottleAndClock(): void
    {
        // Always the per-process array store: never a shared Redis, whatever the environment says.
        config(['cache.default' => 'array']);
        Cache::forgetDriver();
        Cache::store('array')->flush();

        // Fixed time of day: bookings made "in 3 days" and 600 s / 24 h throttle windows behave the same on every run.
        Carbon::setTestNow(Carbon::now()->startOfDay()->setTime(12, 0));
    }

    /** Clears every throttle counter the portal keeps for one phone number. */
    protected function clearPortalThrottle(string $normalizedPhone): void
    {
        $hash = hash('sha256', $normalizedPhone);
        foreach (['portal_otp:', 'portal_otp_day:', 'portal_web_verify:'] as $prefix) {
            RateLimiter::clear($prefix.$hash);
        }
    }
}
