<?php

return [
    // Defaults for anonymous online booking; a practice can override them in organizations.settings.booking.
    'limits' => [
        'min_notice_hours' => (int) env('BOOKING_MIN_NOTICE_HOURS', 2),
        'max_advance_days' => (int) env('BOOKING_MAX_ADVANCE_DAYS', 120),
        'max_pending_requests' => (int) env('BOOKING_MAX_PENDING', 50),
        'max_active_per_phone' => (int) env('BOOKING_MAX_ACTIVE_PER_PHONE', 3),
    ],
    'waitlist' => [
        // How long a freed slot is offered to one waiting person before the next one is tried.
        'offer_hours' => (int) env('WAITLIST_OFFER_HOURS', 4),
        'max_waiting_per_practice' => (int) env('WAITLIST_MAX_WAITING', 200),
    ],
];
