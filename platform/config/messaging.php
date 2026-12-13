<?php

/*
| Channel cascade for owner messages (spec 008, ADR-0019): one-time login codes (OTP), appointment
| reminders, appointment confirmations and waiting-list offers (C-14) go over the FIRST channel in the configured order that is (1) switched on by its own flag,
| (2) fully configured (fail-closed: no keys, no channel), (3) switched on for the owner's practice,
| (4) allowed by the owner (consent / not withdrawn) and (5) reachable for this owner (linked chat,
| phone number, e-mail). A failing channel falls through to the next one.
|
| Every flag defaults to OFF. SMS is the LAST and an OPTIONAL channel: the product works without it.
| No credential has a default value; they come from the environment / secrets manager only.
*/
return [
    // Known keys: telegram, viber, whatsapp, sms, mail, push (push: reminders only).
    'order' => [
        'otp' => array_values(array_filter(array_map('trim', explode(',', (string) env('OTP_CHANNEL_ORDER', 'telegram,viber,whatsapp,sms,mail'))))),
        'reminder' => array_values(array_filter(array_map('trim', explode(',', (string) env('REMINDER_CHANNEL_ORDER', 'telegram,viber,whatsapp,sms,mail,push'))))),
        // C-14: appointment confirmation and waiting-list offer use the same cascade; push is reminders only.
        'confirmation' => array_values(array_filter(array_map('trim', explode(',', (string) env('CONFIRMATION_CHANNEL_ORDER', 'telegram,viber,whatsapp,sms,mail'))))),
        'waitlist' => array_values(array_filter(array_map('trim', explode(',', (string) env('WAITLIST_CHANNEL_ORDER', 'telegram,viber,whatsapp,sms,mail'))))),
    ],

    // Lifetime of the one-time token that links an owner's chat to a practice (handed out at reception).
    'link_token_ttl_minutes' => (int) env('CHANNEL_LINK_TOKEN_TTL_MINUTES', 60),

    // Webhook replay window for LINK events that carry a provider timestamp (STOP is always honoured).
    'webhook_max_age_seconds' => (int) env('CHANNEL_WEBHOOK_MAX_AGE', 600),

    'channels' => [
        'telegram' => [
            'enabled' => (bool) env('TELEGRAM_ENABLED', false),
            'bot_token' => env('TELEGRAM_BOT_TOKEN', ''),
            'bot_username' => env('TELEGRAM_BOT_USERNAME', ''),      // without @
            'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET', ''),   // setWebhook secret_token, [A-Za-z0-9_-]
            'api_base' => 'https://api.telegram.org',
            'timeout' => 10,
        ],
        'viber' => [
            'enabled' => (bool) env('VIBER_ENABLED', false),
            'auth_token' => env('VIBER_AUTH_TOKEN', ''),
            'bot_uri' => env('VIBER_BOT_URI', ''),                    // public account URI
            'sender_name' => env('VIBER_SENDER_NAME', ''),            // neutral display name
            'api_base' => 'https://chatapi.viber.com/pa',
            'timeout' => 10,
        ],
        'whatsapp' => [
            'enabled' => (bool) env('WHATSAPP_ENABLED', false),
            'access_token' => env('WHATSAPP_ACCESS_TOKEN', ''),
            'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID', ''),
            'business_number' => env('WHATSAPP_BUSINESS_NUMBER', ''), // digits, for the wa.me link
            'app_secret' => env('WHATSAPP_APP_SECRET', ''),
            'verify_token' => env('WHATSAPP_VERIFY_TOKEN', ''),
            // Meta-approved templates (one body variable each); without one the kind is not sent over WhatsApp.
            'templates' => [
                'otp' => env('WHATSAPP_TEMPLATE_OTP', ''),
                'reminder' => env('WHATSAPP_TEMPLATE_REMINDER', ''),
                'confirmation' => env('WHATSAPP_TEMPLATE_CONFIRMATION', ''),  // variables: animal, practice, when
                'waitlist' => env('WHATSAPP_TEMPLATE_WAITLIST', ''),          // variables: animal, practice, when, hours
            ],
            'otp_code_button' => (bool) env('WHATSAPP_OTP_CODE_BUTTON', true),
            'template_language' => env('WHATSAPP_TEMPLATE_LANGUAGE', 'hr'),
            'graph_base' => 'https://graph.facebook.com/v21.0',
            'timeout' => 10,
        ],
        // SMS is OPTIONAL and last. The gateway itself is configured in config/services.php (SMS_DRIVER, INFOBIP_*).
        'sms' => [
            'enabled' => (bool) env('SMS_ENABLED', false),
        ],
        // E-mail as the OTP fallback for an owner that has an e-mail address and no linked chat.
        'mail' => [
            'enabled_otp' => (bool) env('OTP_EMAIL_ENABLED', false),
            'enabled_reminder' => (bool) env('REMINDER_EMAIL_ENABLED', true),
            'enabled_confirmation' => (bool) env('CONFIRMATION_EMAIL_ENABLED', true),
            'enabled_waitlist' => (bool) env('WAITLIST_EMAIL_ENABLED', true),
        ],
        'push' => [
            'enabled_reminder' => (bool) env('REMINDER_PUSH_ENABLED', true),
        ],
    ],
];
