<?php

/*
|--------------------------------------------------------------------------
| Fiskalizacija (ISKLJUCENO zadano, fail-closed)
|--------------------------------------------------------------------------
|
| Kljucevi jurisdikcija su oni koji se cuvaju u organizations/invoices.fiscalization_jurisdiction: `fbi` (Federacija BiH), `rs` (REPUBLIKA SRPSKA),
| `serbia` (SRBIJA) i `mk`. `rs` ovdje NIJE Srbija. Jurisdikcija se uzima iz ORGANIZACIJE (zasebno polje), nikad globalno; zadana `default` nema.
|
| `rs` je integrisan SAMO preko OFS ESIR API-ja (outbox, App\Support\Fiscal\Ofs\OfsRsFiscalAdapter), preneseno iz pilota (dental-saas); NIJE provjereno na
| uredjaju ni u sandboxu Poreske uprave. `enabled` je PLATFORMSKI prekidac (kill switch): dok je false nista se ne salje uredjaju. Postavke po organizaciji
| (mod off/optional/required, URL, sifrovan kljuc, serijski broj) su u tabeli `fiscal_settings`. Poreske oznake dolaze iskljucivo iz `/api/status` uredjaja.
| Vidi docs/FISCALIZATION-RS-OFS.md.
|
| `fbi`, `serbia` i `mk` NEMAJU integraciju (raniji skelet sa izmisljenim adapterima i podrazumijevanim endpointima je uklonjen): ne mogu se ukljuciti.
*/

return [
    'default' => null,

    'jurisdictions' => [
        'fbi' => ['name' => 'Federacija BiH', 'enabled' => false, 'integrated' => false],
        'rs' => [
            'name' => 'Republika Srpska',
            'enabled' => (bool) env('FISCALIZATION_RS_ENABLED', false),
            'integrated' => true,
            'timeout_seconds' => (int) env('FISCALIZATION_RS_TIMEOUT_SECONDS', 15),
            // Bazni URL OFS Clouda NIJE u javnoj dokumentaciji: obavezno polje bez zadane vrijednosti.
            'cloud_base_url' => env('FISCALIZATION_RS_CLOUD_BASE_URL'),
            // Probni racuni (invoiceType=Training) u produkciji su zabranjeni dok se ovo izricito ne ukljuci.
            'allow_training_in_production' => (bool) env('FISCALIZATION_RS_ALLOW_TRAINING_IN_PRODUCTION', false),
            // Neutralni naziv stavke na racunu (nikad naziv usluge, zivotinje ni zahvata).
            'generic_item_name' => env('FISCALIZATION_RS_GENERIC_ITEM_NAME', 'Usluga'),
            'outbox' => [
                'max_post_attempts' => (int) env('FISCALIZATION_RS_MAX_POST_ATTEMPTS', 8),
                'backoff_seconds' => [15, 60, 300, 900, 3600],
                // OFS pamti samo poslednjih 100 RequestId: nakon ovog prozora prazna provjera ne dokazuje da racun nije fiskalizovan.
                'reconcile_window_minutes' => (int) env('FISCALIZATION_RS_RECONCILE_WINDOW_MINUTES', 30),
                'reconcile_min_wait_seconds' => (int) env('FISCALIZATION_RS_RECONCILE_MIN_WAIT_SECONDS', 30),
                'lease_seconds' => 120,
            ],
        ],
        'serbia' => ['name' => 'Srbija', 'enabled' => false, 'integrated' => false],
        'mk' => ['name' => 'Severna Makedonija', 'enabled' => false, 'integrated' => false],
    ],

    'fail_closed' => true,
    'neutral_line_item_name' => 'Usluga',
];
