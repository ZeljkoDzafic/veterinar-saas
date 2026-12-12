<?php

// Owner messaging channels (spec 008). Texts are neutral: no clinical content, no animal names in login codes.
return [
    'otp' => [
        'text' => 'Moj Veterinar: your sign-in code is :code. It is valid for 10 minutes. Do not share it with anyone.',
        'subject' => 'Moj Veterinar: sign-in code',
    ],
    'chat' => [
        'linked' => 'Connected. You will receive sign-in codes and appointment reminders here. Send STOP to turn this off.',
        'stopped' => 'Messages are turned off. Ask the practice for a new link to turn them on again.',
        'invalid' => 'The link has expired or is not valid. Ask the practice for a new one.',
    ],
    'names' => [
        'telegram' => 'Telegram',
        'viber' => 'Viber',
        'whatsapp' => 'WhatsApp',
        'sms' => 'SMS',
        'mail' => 'E-mail',
        'push' => 'Push notifications',
    ],
    'admin' => [
        'nav' => 'Messaging channels',
        'title' => 'Channels for codes and reminders',
        'intro' => 'The order is Telegram, Viber, WhatsApp, then SMS (optional). The platform switches channels on; here you can only switch them off for your practice. Secret keys are never shown here.',
        'platform_on' => 'Platform: ready',
        'platform_off' => 'Platform: not enabled or not configured',
        'enabled' => 'Enabled for this practice',
        'saved' => 'Setting saved.',
        'link_action' => 'Connect a messaging channel',
        'link_channel' => 'Channel',
        'link_title' => 'Connection link',
        'link_help' => 'The owner opens the link (or scans the QR code) on their phone. The link is short-lived and works once. It is shown only now.',
        'link_none' => 'No channel can be connected. The platform has to enable Telegram, Viber or WhatsApp.',
        'link_unavailable' => 'That channel is not available.',
        'status_linked' => 'Connected',
        'status_not_linked' => 'Not connected',
        'status_stopped' => 'Opted out (STOP)',
    ],
    'login_hint' => 'Codes arrive over Telegram, Viber or WhatsApp if you connected them with your practice. If you have no connected channel, ask the practice for a connection link or QR code.',
];
