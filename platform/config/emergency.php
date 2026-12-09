<?php

return [
    'national_numbers' => [
        'BA_FBIH' => '124',
        'BA_RS' => '124',
        'BA_BD' => '124',
        'RS' => '1985',
        'ME' => '112',
        'MK' => '194',
        'SI' => '112',
        'HR' => '112',
        'EU' => '112',
    ],
    'routing' => [
        'initial_radius_km' => 25,
        'max_radius_km' => 100,
        'radius_step_km' => 10,
        'require_species_match' => true,
        'require_emergency_capable' => true,
    ],
    'duty_shift' => [
        'min_duration_hours' => 4,
        'max_duration_hours' => 24,
        'allow_cross_midnight' => true,
        'require_team' => true,
        'min_team_size' => 2,
    ],
    'emergency_reserve_slot_types' => ['emergency', 'surgery'],
    'public_display' => [
        'show_phone_immediately' => true,
        'show_address' => true,
        'show_duty_hours' => true,
    ],
];
