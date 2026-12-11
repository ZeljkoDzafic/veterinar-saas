<?php

return [
    'title' => 'Registracija',
    'heading' => 'Registrujte se',
    'actions' => [
        'login' => [
            'before' => 'ili',
            'label' => 'prijavite se na svoj nalog',
        ],
    ],
    'form' => [
        'email' => [
            'label' => 'Adresa e-pošte',
        ],
        'name' => [
            'label' => 'Ime',
        ],
        'password' => [
            'label' => 'Šifra',
            'validation_attribute' => 'šifra',
        ],
        'password_confirmation' => [
            'label' => 'Potvrdite šifru',
        ],
        'actions' => [
            'register' => [
                'label' => 'Registrujte se',
            ],
        ],
    ],
    'notifications' => [
        'throttled' => [
            'title' => 'Previše pokušaja registracije',
            'body' => 'Pokušajte ponovo za :seconds sekundi.',
        ],
    ],
];
