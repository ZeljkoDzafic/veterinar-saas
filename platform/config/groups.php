<?php

// 006-tender-groups-warehouses: grupacija veterinarskih jedinica (TD Aneks 3, 2.1: centrala,
// do 5 apoteka, do 20 ambulanti, do 100 korisnika). Vrijednosti su iz tenderske dokumentacije,
// ne preporuka proizvoda; promjena je poslovna odluka.
return [
    'limits' => [
        'headquarters' => 1,
        'pharmacy' => 5,
        'clinic' => 20,
    ],
    // Informativno: ukupan broj korisnika grupacije. Za sada se samo prikazuje, ne primjenjuje.
    'max_users' => 100,
];
