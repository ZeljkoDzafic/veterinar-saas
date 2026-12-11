<?php

return [
    'title' => 'Ponovno postavljanje šifre',
    'heading' => 'Postavite novu šifru',
    'form' => [
        'email' => [
            'label' => 'Adresa e-pošte',
        ],
        'password' => [
            'label' => 'Šifra',
            'validation_attribute' => 'šifra',
        ],
        'password_confirmation' => [
            'label' => 'Potvrdite šifru',
        ],
        'actions' => [
            'reset' => [
                'label' => 'Postavi šifru',
            ],
        ],
    ],
    'notifications' => [
        'throttled' => [
            'title' => 'Previše pokušaja',
            'body' => 'Pokušajte ponovo za :seconds sekundi.',
        ],
    ],
];
