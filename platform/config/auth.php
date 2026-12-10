<?php

use App\Models\Owner;
use App\Models\User;

return [
    'defaults' => [
        'guard' => 'web',
        'passwords' => 'users',
    ],
    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
        'api' => [
            'driver' => 'sanctum',
            'provider' => 'users',
        ],
        'portal' => [
            'driver' => 'sanctum',
            'provider' => 'owners',
        ],
    ],
    'providers' => [
        'users' => [
            'driver' => 'rls-eloquent',
            'model' => User::class,
        ],
        'owners' => [
            'driver' => 'eloquent',
            'model' => Owner::class,
        ],
    ],
    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],
        'owners' => [
            'provider' => 'owners',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],
    'password_confirmation_timeout' => 10800,

    /*
    | Staff multi-factor authentication (A-04). Email one-time code by default; optional TOTP
    | (authenticator app) once a user enrols. Mandatory in production; set STAFF_MFA_REQUIRED
    | explicitly to override (deploy:check fails if it is off in production).
    */
    'staff_mfa' => [
        'required' => (bool) env('STAFF_MFA_REQUIRED', env('APP_ENV') === 'production'),
        'code_ttl_minutes' => 10,
    ],
];
