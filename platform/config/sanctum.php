<?php

use App\Http\Middleware\EncryptCookies;
use App\Http\Middleware\VerifyCsrfToken;

return [
    'use' => env('SANCTUM_STATEFUL_DOMAINS', 'localhost:8000,localhost:3000,127.0.0.1:8000'),
    // Tokens expire (minutes); default 30 days. Mobile re-authenticates via OTP.
    'expiration' => (int) env('SANCTUM_TOKEN_EXPIRATION_MINUTES', 60 * 24 * 30),
    // No session-cookie (SPA) authentication: only bearer tokens, so a logged-in staff session
    // can never authenticate an API/portal request by accident (A-15).
    'guard' => [],
    'token_prefix' => '',
    'middleware' => [
        'verify_csrf_token' => VerifyCsrfToken::class,
        'encrypt_cookies' => EncryptCookies::class,
    ],
    'personal_access_token' => [
        'enabled' => true,
        'name' => 'Personal Access Token',
        'expiration' => (int) env('SANCTUM_TOKEN_EXPIRATION_MINUTES', 60 * 24 * 30),
    ],
];
