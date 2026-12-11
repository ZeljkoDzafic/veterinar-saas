<?php

use App\Notifications\Channels\PushChannel;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\Channels\WhatsAppChannel;

return [
    'default' => env('NOTIFICATION_CHANNEL', 'database'),
    'channels' => [
        'database' => ['driver' => 'database', 'table' => 'notification_log'],
        'mail' => ['driver' => 'mail', 'via' => 'mail'],
        'sms' => [
            'driver' => 'custom',
            'via' => SmsChannel::class,
            'provider' => env('SMS_PROVIDER', 'infobip'),
        ],
        'whatsapp' => [
            'driver' => 'custom',
            'via' => WhatsAppChannel::class,
        ],
        'push' => [
            'driver' => 'custom',
            'via' => PushChannel::class,
        ],
    ],
    'cascade' => [
        'default' => ['push', 'whatsapp', 'sms', 'mail'],
        'emergency' => ['sms', 'push', 'whatsapp', 'mail'],
        'appointment' => ['push', 'mail', 'sms'],
        'vaccination' => ['push', 'mail', 'sms', 'whatsapp'],
        'medication' => ['push', 'mail'],
    ],
    'reminders' => [
        // Hours before the start; one reminder per window, only for appointments booked earlier than the window.
        'windows_hours' => [24, 2],
    ],
    'opt_in_required' => true,
    'rate_limit' => [
        'sms' => 10,
        'whatsapp' => 10,
        'push' => 50,
        'mail' => 100,
    ],
];
