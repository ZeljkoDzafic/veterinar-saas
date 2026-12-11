<?php

/*
 * Owner portal login (ADR-0016). One token = one owner row = one practice. The flags below are the
 * hardening recommended in the ADR; defaults keep the current behaviour so nothing changes silently.
 */
return [
    'otp' => [
        // When true the `practice` slug is mandatory: no "oldest owner record" guess for a phone that
        // exists in several practices (avoids sending a code for, and issuing a token to, a practice
        // the person did not choose). The mobile client must then ask for the practice first.
        'require_practice' => (bool) env('PORTAL_OTP_REQUIRE_PRACTICE', false),

        // SMS cost control: maximum codes per phone per 24 h (0 = off). Same generic answer when hit.
        'daily_limit_per_phone' => (int) env('PORTAL_OTP_DAILY_LIMIT', 10),
    ],

    'appointments' => [
        // Owner self-cancel is refused closer than this to the start (the practice then has to be called).
        'cancel_min_hours' => (int) env('PORTAL_CANCEL_MIN_HOURS', 2),
    ],
];
