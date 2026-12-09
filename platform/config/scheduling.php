<?php

return [
    'default_booking_mode' => 'indirect',
    'slot_interval_minutes' => 15,
    'max_advance_booking_days' => 90,
    'min_advance_booking_minutes' => 30,
    'buffer' => [
        'default_before' => 5,
        'default_after' => 5,
        'surgery_before' => 15,
        'surgery_after' => 30,
        'hospitalization_before' => 10,
        'hospitalization_after' => 10,
    ],
    'emergency_reserve_slots_per_day' => 4,
    'waitlist' => [
        'enabled' => true,
        'auto_notify' => true,
        'notification_window_minutes' => 30,
        'max_per_user' => 3,
    ],
    'cancellation' => [
        'default_notice_hours' => 24,
        'no_show_fee_enabled' => true,
        'no_show_fee_percentage' => 50,
    ],
    'recurring' => [
        'max_occurrences' => 52,
        'max_end_date_months' => 12,
        'frequencies' => ['daily', 'weekly', 'biweekly', 'monthly'],
    ],
    'reminders' => [
        'appointment' => [1440, 120], // 24h, 2h
        'vaccination' => [7, 3, 1], // days
        'medication' => [7], // days before refill needed
    ],
    'timezone_handling' => 'location', // 'location' | 'organization' | 'user'
];
