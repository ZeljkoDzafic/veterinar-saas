<?php

/*
 * D-01: planovi pretplate: SAMO MEHANIKA (limiti i entitlements). ADR-0020.
 *
 * VAZNO:
 *  - CIJENE NISU u kodu. To je poslovna odluka vlasnika proizvoda: `price` je namjerno null i NE koristi se nigdje u
 *    logici. Kad se odluče, upisuju se ovdje (ili kod billing provajdera), ne u servise.
 *  - Planovi `basic`, `standard` i `group` su PRIMJERI strukture (`example` => true): brojevi nisu potvrđeni i ne smiju
 *    se prodavati dok ih vlasnik ne potvrdi. `pilot` je plan bez ograničenja za postojeće (grandfathered) ambulante.
 *  - Sve je iza zastavice `plan_entitlements` (`PLAN_ENTITLEMENTS_ENABLED`, zadano ISKLJUČENO). Dok je isključena,
 *    nijedan limit se ne provodi i svaka funkcija je dostupna, tj. ponašanje je isto kao prije D-01.
 *  - Limit `null` = neograničeno. Entitlement `true` = uključeno.
 *  - Plan ambulante se čita iz `organizations.plan_code`; bez vrijednosti važi `default`. Jedinice grupacije (apoteke,
 *    ambulante) koriste plan CENTRALE (jedan plan po grupaciji); limiti `users`, `clinics`, `pharmacies` se broje na
 *    nivou grupacije i NE mogu premašiti tvrde granice iz `config/groups.php` (5 apoteka, 20 ambulanti, 100 korisnika,
 *    TD Aneks 3, 2.1): važi manje od ta dva.
 *  - Isteklo: probni period (`organizations.trial_ends_at`) ili pretplata (`subscription_ends_at`) + `grace_days`
 *    prebacuje ambulantu na `fallback` plan. Podaci se NE brišu i ništa se ne zaključava; blokira se samo kreiranje
 *    novih redova preko limita i funkcije van plana.
 *  - `storage_mb` je zbir veličina dokumenata (MB). Provodi se pri kreiranju dokumenta.
 */
return [
    'enabled' => (bool) env('PLAN_ENTITLEMENTS_ENABLED', false),

    // Plan ambulante bez `plan_code`.
    'default' => 'pilot',

    // Plan za nepoznat kôd i za isteklu pretplatu/probni period.
    'fallback' => 'basic',

    // Dani nakon `subscription_ends_at` u kojima plan još važi (odluka vlasnika; ovo je primjer).
    'grace_days' => (int) env('PLAN_GRACE_DAYS', 7),

    'plans' => [
        'pilot' => [
            'label' => 'Pilot',
            'example' => false,
            'price' => null,
            // Bez ograničenja i bez isteka: ne traži pretplatu.
            'requires_subscription' => false,
            'limits' => [
                'users' => null, 'clinics' => null, 'pharmacies' => null, 'animals' => null,
                'owners' => null, 'storage_mb' => null, 'api_keys' => null,
            ],
            'entitlements' => [
                'ai_note_draft' => true, 'channel_sms' => true, 'channel_viber' => true, 'channel_whatsapp' => true,
                'channel_telegram' => true, 'groups' => true, 'warehouses' => true, 'api_access' => true,
                'directory_priority' => true, 'deposits_packages' => true,
            ],
        ],

        // PRIMJER niskog nivoa (nije potvrđeno).
        'basic' => [
            'label' => 'Basic (primjer)',
            'example' => true,
            'price' => null,
            'requires_subscription' => true,
            'limits' => [
                'users' => 3, 'clinics' => 0, 'pharmacies' => 0, 'animals' => 500,
                'owners' => 400, 'storage_mb' => 512, 'api_keys' => 0,
            ],
            'entitlements' => [
                'ai_note_draft' => false, 'channel_sms' => false, 'channel_viber' => false, 'channel_whatsapp' => false,
                'channel_telegram' => true, 'groups' => false, 'warehouses' => false, 'api_access' => false,
                'directory_priority' => false, 'deposits_packages' => false,
            ],
        ],

        // PRIMJER srednjeg nivoa (nije potvrđeno).
        'standard' => [
            'label' => 'Standard (primjer)',
            'example' => true,
            'price' => null,
            'requires_subscription' => true,
            'limits' => [
                'users' => 10, 'clinics' => 0, 'pharmacies' => 0, 'animals' => 5000,
                'owners' => 4000, 'storage_mb' => 5120, 'api_keys' => 3,
            ],
            'entitlements' => [
                'ai_note_draft' => true, 'channel_sms' => true, 'channel_viber' => true, 'channel_whatsapp' => true,
                'channel_telegram' => true, 'groups' => false, 'warehouses' => true, 'api_access' => true,
                'directory_priority' => false, 'deposits_packages' => true,
            ],
        ],

        // PRIMJER za grupaciju (nije potvrđeno); gornje granice ipak čuva config/groups.php.
        'group' => [
            'label' => 'Grupacija (primjer)',
            'example' => true,
            'price' => null,
            'requires_subscription' => true,
            'limits' => [
                'users' => 100, 'clinics' => 20, 'pharmacies' => 5, 'animals' => null,
                'owners' => null, 'storage_mb' => 51200, 'api_keys' => 10,
            ],
            'entitlements' => [
                'ai_note_draft' => true, 'channel_sms' => true, 'channel_viber' => true, 'channel_whatsapp' => true,
                'channel_telegram' => true, 'groups' => true, 'warehouses' => true, 'api_access' => true,
                'directory_priority' => true, 'deposits_packages' => true,
            ],
        ],
    ],
];
