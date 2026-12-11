<?php

return [
    'label' => 'Navigacija po stranicama',
    'overview' => '{1} Prikazuje 1 rezultat|[2,*]Prikazivanje :first od :last od ukupno :total rezultata',
    'fields' => [
        'records_per_page' => [
            'label' => 'po stranici',
            'options' => [
                'all' => 'Svi',
            ],
        ],
    ],
    'actions' => [
        'first' => [
            'label' => 'Prva',
        ],
        'go_to_page' => [
            'label' => 'Idite na stranicu :page',
        ],
        'last' => [
            'label' => 'Zadnja',
        ],
        'next' => [
            'label' => 'Dalje',
        ],
        'previous' => [
            'label' => 'Nazad',
        ],
    ],
];
