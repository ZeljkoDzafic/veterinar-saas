<?php

use App\Http\Middleware\EncryptCookies;
use App\Http\Middleware\VerifyCsrfToken;

return [
    'use' => env('SANCTUM_STATEFUL_DOMAINS', 'localhost:8000,localhost:3000,127.0.0.1:8000'),
    'expiration' => null,
    'token_prefix' => '',
    'middleware' => [
        'verify_csrf_token' => VerifyCsrfToken::class,
        'encrypt_cookies' => EncryptCookies::class,
    ],
    'personal_access_token' => [
        'enabled' => true,
        'name' => 'Personal Access Token',
        'expiration' => 365 * 24 * 60, // 1 year
    ],
];
