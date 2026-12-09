<?php

return [
    'name' => env('APP_NAME', 'Veterinar-SAAS'),
    'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => env('APP_URL', 'http://localhost:8000'),
    'asset_url' => env('ASSET_URL'),
    'timezone' => 'Europe/Sarajevo',
    'locale' => 'bs',
    'fallback_locale' => 'bs',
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
