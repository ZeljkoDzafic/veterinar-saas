<?php

return [
    'actions' => [
        'register' => [
            'before' => 'ili',
            'label' => 'napravite nalog',
        ],
        'request_password_reset' => [
            'label' => 'Zaboravili ste šifru?',
        ],
    ],
    'notifications' => [
        'throttled' => [
            'body' => 'Pokušajte ponovo za :seconds sekundi.',
        ],
    ],
];
