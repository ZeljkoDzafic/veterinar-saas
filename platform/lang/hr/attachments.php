<?php

return [
    'title' => 'Prilozi',
    'add' => 'Dodaj prilog',
    'type' => 'Vrsta',
    'types' => [
        'report' => 'Izvještaj',
        'lab_result' => 'Laboratorijski nalaz',
        'certificate' => 'Certifikat',
        'consent_form' => 'Obrazac saglasnosti',
        'prescription' => 'Recept',
        'image' => 'Slika',
        'other' => 'Ostalo',
    ],
    'visibility' => 'Vidljivost',
    'visibilities' => [
        'private' => 'Samo osoblje (privatno)',
        'owner' => 'Vidi i vlasnik',
        'organization' => 'Cijela ambulanta',
    ],
    'visibility_help' => 'Vlasnik vidi prilog u portalu samo ako izaberete "Vidi i vlasnik".',
    'file' => 'Datoteka',
    'file_help' => 'PDF, JPEG ili PNG, najviše 10 MB.',
    'size' => 'Veličina',
    'by' => 'Dodao',
    'added' => 'Dodato',
    'download' => 'Preuzmi',
    'errors' => [
        'type' => 'Dozvoljeni su samo PDF, JPEG i PNG.',
        'size' => 'Datoteka je veća od 10 MB.',
        'empty' => 'Datoteka je prazna ili nije primljena.',
        'kind' => 'Nepoznata vrsta priloga.',
        'visibility' => 'Nepoznata vidljivost.',
    ],
];
