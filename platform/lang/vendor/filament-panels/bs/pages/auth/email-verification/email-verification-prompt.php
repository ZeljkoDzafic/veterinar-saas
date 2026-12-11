<?php

return [
    'title' => 'Potvrdite adresu e-pošte',
    'heading' => 'Potvrdite adresu e-pošte',
    'actions' => [
        'resend_notification' => [
            'label' => 'Pošalji ponovo',
        ],
    ],
    'messages' => [
        'notification_not_received' => 'Niste primili poruku koju smo poslali?',
        'notification_sent' => 'Poslali smo poruku na :email s uputstvom kako da potvrdite adresu e-pošte.',
    ],
    'notifications' => [
        'notification_resent' => [
            'title' => 'Poruka je ponovo poslana.',
        ],
        'notification_resend_throttled' => [
            'title' => 'Previše pokušaja slanja',
            'body' => 'Pokušajte ponovo za :seconds sekundi.',
        ],
    ],
];
