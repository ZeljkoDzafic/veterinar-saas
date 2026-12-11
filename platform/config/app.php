<?php

return [
    'name' => env('APP_NAME', 'Moj Veterinar'),
    'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => env('APP_URL', 'http://localhost:8000'),
    'asset_url' => env('ASSET_URL'),
    'timezone' => env('APP_TIMEZONE', 'Europe/Sarajevo'),
    // Serbian Latin is the default UI language; Cyrillic is opt-in only ('sr-Cyrl').
    // Storage and server time stay UTC; this is only how times are written to people (BA/HR/RS: CET).
    'display_timezone' => env('APP_DISPLAY_TIMEZONE', 'Europe/Sarajevo'),

    'locale' => env('APP_LOCALE', 'sr'),
    'fallback_locale' => 'sr',
    'faker_locale' => 'bs_BA',
    'cipher' => 'AES-256-CBC',
    'key' => env('APP_KEY'),
    'previous_keys' => [
        ...array_filter(
            explode(',', env('APP_PREVIOUS_KEYS', ''))
        ),
    ],
    'maintenance' => [
        'driver' => 'file',
        'store' => env('MAINTENANCE_STORE', 'database'),
    ],
];
