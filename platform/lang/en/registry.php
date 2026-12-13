<?php

return [
    'duplicate' => [
        'title' => 'Chip already exists',
        'in_practice' => ':count animal(s) with this chip already exist in this practice.',
        'in_group' => 'The sister unit :unit (:city) has an animal with this chip.',
        'not_blocking' => 'This is only a warning; saving is not blocked.',
        'help' => 'The same chip on several charts is a warning, not a block. Check for a data entry mistake or an ownership transfer.',
    ],
    'search' => [
        'action' => 'Search by microchip',
        'help' => 'Searches this practice and, for a group, reports only the name of a sister unit that has an animal with that chip. No national registry is connected.',
        'field' => 'Microchip number (15 digits)',
        'title' => 'Chip search result',
        'invalid' => 'The microchip must have exactly 15 digits.',
        'none' => 'No animal with this chip was found in your practice or group.',
        'in_practice' => 'This practice: :name (:url)',
        'in_group' => 'Sister unit: :unit (:city)',
        'registry_unavailable' => 'The national registry is not connected, so the search does not include it.',
    ],
    'public' => [
        'invalid' => 'The microchip must have exactly 15 digits.',
    ],
];
