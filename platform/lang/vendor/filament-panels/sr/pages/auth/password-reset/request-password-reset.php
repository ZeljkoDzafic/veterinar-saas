<?php

return [
    'title' => 'Ponovno postavljanje šifre',
    'heading' => 'Zaboravili ste šifru?',
    'actions' => [
        'login' => [
            'label' => 'nazad na prijavu',
        ],
    ],
    'form' => [
        'email' => [
            'label' => 'Adresa e-pošte',
        ],
        'actions' => [
            'request' => [
                'label' => 'Pošalji poruku',
            ],
        ],
    ],
    'notifications' => [
        'sent' => [
            'body' => 'Ako nalog ne postoji, poruku nećete dobiti.',
        ],
        'throttled' => [
            'title' => 'Previše zahtjeva',
            'body' => 'Pokušajte ponovo za :seconds sekundi.',
        ],
    ],
];
