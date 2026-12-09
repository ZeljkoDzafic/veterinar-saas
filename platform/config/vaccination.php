<?php

return [
    'protocols' => [
        'CANINE' => [
            'core' => [
                ['name' => 'DHPPi', 'doses' => [6, 9, 12, 16, 52], 'unit' => 'weeks', 'interval_weeks' => 3],
                ['name' => 'Rabies', 'doses' => [12], 'unit' => 'weeks', 'boosters' => [52, 104, 156]],
            ],
            'non_core' => [
                ['name' => 'Leptospirosis', 'doses' => [12, 16], 'unit' => 'weeks', 'boosters' => [52]],
                ['name' => 'Bordetella', 'doses' => [8], 'unit' => 'weeks', 'boosters' => [52]],
                ['name' => 'Lyme', 'doses' => [12, 16], 'unit' => 'weeks', 'boosters' => [52]],
            ],
        ],
        'FELINE' => [
            'core' => [
                ['name' => 'FVRCP', 'doses' => [6, 9, 12, 16], 'unit' => 'weeks', 'interval_weeks' => 3],
                ['name' => 'Rabies', 'doses' => [12], 'unit' => 'weeks', 'boosters' => [52, 104, 156]],
            ],
            'non_core' => [
                ['name' => 'FeLV', 'doses' => [8, 12], 'unit' => 'weeks', 'boosters' => [52]],
                ['name' => 'FIV', 'doses' => [8, 12], 'unit' => 'weeks', 'boosters' => [52]],
            ],
        ],
        'EQUINE' => [
            'core' => [
                ['name' => 'Tetanus', 'doses' => [26, 28], 'unit' => 'weeks', 'boosters' => [52]],
                ['name' => 'EEE/WEE', 'doses' => [26, 28], 'unit' => 'weeks', 'boosters' => [52]],
                ['name' => 'West Nile', 'doses' => [26, 28], 'unit' => 'weeks', 'boosters' => [52]],
                ['name' => 'Rabies', 'doses' => [26], 'unit' => 'weeks', 'boosters' => [52]],
            ],
            'risk_based' => [
                ['name' => 'Influenza', 'doses' => [26, 28], 'unit' => 'weeks', 'boosters' => [26]],
                ['name' => 'Strangles', 'doses' => [26, 28], 'unit' => 'weeks', 'boosters' => [52]],
            ],
        ],
    ],
    'default_country' => 'BA',
    'reminder_days' => [7, 3, 1],
    'certificate' => [
        'template' => 'pdf.vaccination-certificate',
        'qr_domain' => env('CERTIFICATE_QR_DOMAIN', 'https://verify.veterinar-saas.example'),
        'validity_years' => 3,
    ],
];
