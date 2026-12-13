<?php

return [
    'duplicate' => [
        'title' => 'Čip već postoji',
        'in_practice' => 'U ovoj ambulanti već postoji :count životinja sa ovim čipom.',
        'in_group' => 'Sestrinska jedinica :unit (:city) ima životinju sa ovim čipom.',
        'not_blocking' => 'Ovo je samo upozorenje; unos nije blokiran.',
        'help' => 'Isti čip u više kartona je upozorenje, ne blokada. Provjerite grešku unosa ili prijenos vlasništva.',
    ],
    'search' => [
        'action' => 'Pretraga po mikročipu',
        'help' => 'Traži u ovoj ambulanti i, za grupaciju, javlja samo naziv sestrinske jedinice koja ima životinju sa tim čipom. Nacionalni registar nije povezan.',
        'field' => 'Broj mikročipa (15 cifara)',
        'title' => 'Rezultat pretrage po čipu',
        'invalid' => 'Mikročip mora imati točno 15 cifara.',
        'none' => 'Nije pronađena nijedna životinja sa ovim čipom u vašoj ambulanti ni grupaciji.',
        'in_practice' => 'Ova ambulanta: :name (:url)',
        'in_group' => 'Sestrinska jedinica: :unit (:city)',
        'registry_unavailable' => 'Nacionalni registar nije povezan, pa pretraga ne obuhvata registar.',
    ],
    'public' => [
        'invalid' => 'Mikročip mora imati točno 15 cifara.',
    ],
];
