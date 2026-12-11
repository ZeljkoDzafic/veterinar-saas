<?php

// Third-party credentials. Everything comes from the environment (secrets manager in production);
// webhook endpoints REFUSE requests while their secret is unset (A-08, fail-closed).
return [
    'anthropic' => [
        // AI nacrt bilješke (ADR-0017). Prazno = isključeno (NullAiGateway). Ključ samo iz okruženja.
        'key' => env('ANTHROPIC_API_KEY'),
    ],

    'stripe' => [
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    'paypal' => [
        'webhook_id' => env('PAYPAL_WEBHOOK_ID'),
        'client_id' => env('PAYPAL_CLIENT_ID'),
        'client_secret' => env('PAYPAL_CLIENT_SECRET'),
        'base_url' => env('PAYPAL_BASE_URL', 'https://api-m.paypal.com'),
    ],

    'whatsapp' => [
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),
        'app_secret' => env('WHATSAPP_APP_SECRET'),
    ],

    'viber' => [
        'auth_token' => env('VIBER_AUTH_TOKEN'),
    ],

    'sms' => [
        // null (default) = no provider, OTP/reminder SMS jobs fail closed. 'infobip' = Infobip gateway.
        'driver' => env('SMS_DRIVER'),
        'webhook_secret' => env('SMS_WEBHOOK_SECRET'),
        'infobip' => [
            'base_url' => env('INFOBIP_BASE_URL'),
            'api_key' => env('INFOBIP_API_KEY'),
            'sender' => env('INFOBIP_SENDER', 'MojVeterinar'),
        ],
    ],
];
