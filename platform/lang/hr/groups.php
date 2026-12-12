<?php

return [
    'errors' => [
        'needs_transaction' => 'Promjena tipa ili nadređene organizacije mora ići kroz servis grupacije.',
        'headquarters_has_units' => 'Centrala ima apoteke ili ambulante; prvo ih premjestite ili uklonite.',
        'headquarters_no_parent' => 'Centrala ne može imati nadređenu organizaciju.',
        'unit_needs_headquarters' => 'Apoteka i ambulanta moraju pripadati centrali (organizaciji tipa centrala).',
        'limit_reached' => 'Grupacija je dostigla ograničenje od :limit (:type).',
        'not_current_tenant' => 'Pregled grupacije je dostupan samo za tekuću organizaciju.',
        'user_limit_reached' => 'Grupacija je dosegnula ograničenje od :limit korisnika.',
    ],
    'types' => [
        'standalone' => 'Samostalna organizacija',
        'headquarters' => 'Centrala',
        'pharmacy' => 'Apoteka',
        'clinic' => 'Ambulanta',
    ],
    'fields' => [
        'type' => 'Tip organizacije',
        'type_help' => 'Grupacija: centrala, do :pharmacies apoteka i do :clinics ambulanti.',
        'parent' => 'Nadređena organizacija (centrala)',
    ],
    'overview' => [
        'nav' => 'Pregled grupacije',
        'title' => 'Pregled grupacije',
        'help' => 'Zbirni podaci po apotekama i ambulantama. Klinički kartoni i podaci o vlasnicima ostaju unutar svake jedinice.',
        'empty' => 'Centrala još nema apoteka ni ambulanti.',
        'unit' => 'Jedinica',
        'type' => 'Tip',
        'appointments' => 'Termini',
        'cancelled' => 'Otkazano (sve vrste)',
        'practitioners' => 'Aktivni veterinari',
        'warehouses' => 'Skladišta',
        'expiring' => 'Serije kojima ističe rok',
        'expired' => 'Istekle serije na stanju',
        'users' => 'Korisnici grupacije: :used od :limit.',
    ],
];
