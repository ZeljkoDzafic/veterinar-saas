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

    'booking' => [
        // Zakazivanje prijavljenog vlasnika (006): najviše toliko budućih termina (requested/confirmed) po vlasniku.
        'max_active_per_owner' => (int) env('PORTAL_BOOKING_MAX_ACTIVE', 5),
        // Usluga sa booking_mode=direct se potvrđuje odmah (samo uz rezervisan resurs); inače ostaje `requested`.
        'auto_confirm_direct' => (bool) env('PORTAL_BOOKING_AUTO_CONFIRM_DIRECT', true),
    ],

    // TB-14: owner's own photo of a pet (private disk, served only to the owner; re-encoded, EXIF dropped).
    'pet_photo' => [
        'max_bytes' => (int) env('PORTAL_PET_PHOTO_MAX_BYTES', 4 * 1024 * 1024),
        'max_pixels' => (int) env('PORTAL_PET_PHOTO_MAX_PIXELS', 16_000_000),
        'max_side' => (int) env('PORTAL_PET_PHOTO_MAX_SIDE', 1280),
    ],

    'lost_pets' => [
        // Javna lista prikazuje samo aktivne prijave mlađe od toliko dana.
        'public_days' => (int) env('PORTAL_LOST_PET_PUBLIC_DAYS', 60),
        // TB-13: photo of a lost pet. OFF until the moderation / legal questions O-7 and O-8 are answered.
        'photos_enabled' => (bool) env('PORTAL_LOST_PET_PHOTOS_ENABLED', false),
        'photo_max_bytes' => (int) env('PORTAL_LOST_PET_PHOTO_MAX_BYTES', 4 * 1024 * 1024),
        'photo_max_pixels' => (int) env('PORTAL_LOST_PET_PHOTO_MAX_PIXELS', 16_000_000),
        'photo_max_side' => (int) env('PORTAL_LOST_PET_PHOTO_MAX_SIDE', 1280),
    ],

    // Web portal for owners (spec 007, ADR-0018): session login after the same SMS code, same RLS context.
    'web' => [
        // Idle timeout of the owner session in minutes (health data: shorter than a "remember me").
        'idle_minutes' => (int) env('PORTAL_WEB_IDLE_MINUTES', 120),
        // Hard cap since the code was entered; after that a new SMS code is required.
        'absolute_minutes' => (int) env('PORTAL_WEB_ABSOLUTE_MINUTES', 60 * 24 * 7),
    ],
];
