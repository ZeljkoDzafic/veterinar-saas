<?php

return [
    'default_warehouse' => 'Glavno skladište',
    'warehouse' => 'Skladište',
    'warehouses' => 'Skladišta',
    'errors' => [
        'quantity_positive' => 'Količina mora biti pozitivna.',
        'same_warehouse' => 'Izvorno i odredišno skladište moraju biti različita.',
        'insufficient_at_source' => 'Nema dovoljno zalihe u izvornom skladištu. Nedostaje :missing :unit.',
        'warehouse_unavailable' => 'Skladište ne postoji ili nije aktivno.',
    ],
    'fields' => [
        'name' => 'Naziv',
        'code' => 'Šifra',
        'kind' => 'Vrsta skladišta',
        'active' => 'Aktivno',
        'address' => 'Adresa',
        'notes' => 'Napomena',
        'default' => 'Zadano',
    ],
    'kinds' => [
        'central' => 'Centralno skladište',
        'pharmacy' => 'Apoteka',
        'unit' => 'Skladište ambulante',
    ],
    'transfer' => [
        'nav' => 'Prenos zalihe',
        'title' => 'Prenos zalihe između skladišta',
        'item' => 'Artikal',
        'from' => 'Iz skladišta',
        'to' => 'U skladište',
        'batch' => 'Serija',
        'batch_help' => 'Ostavite prazno da se zaliha uzme redom po roku trajanja (prvo ističe, prvo izlazi).',
        'quantity' => 'Količina',
        'reason' => 'Razlog',
        'done' => 'Prenos je evidentiran.',
        'submit' => 'Prenesi',
    ],
    'movement_types' => [
        'receipt' => 'Prijem',
        'dispense' => 'Izdavanje',
        'administration' => 'Primjena',
        'waste' => 'Otpis',
        'adjustment' => 'Korekcija',
        'transfer' => 'Prenos',
        'return' => 'Povrat',
    ],
];
