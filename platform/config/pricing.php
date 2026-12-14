<?php

/*
 * Javni cjenovnik (/cijene). JEDINI izvor cijena za javnu stranicu, komponentu <x-pricing.plans> i platform widget.
 *
 * STANJE (2026-12-14): iznosi su PREPORUKA iz CIJENE-TRZISTE-2026-12.md koju je vlasnik potvrdio instrukcijom
 * "stavi cijenu"; nisu konačna poslovna odluka i mogu se mijenjati. Iznos null ostaje "Cijena na upit". Cijene se
 * mijenjaju SAMO ovdje (po valuti), npr. 'price' => ['BAM' => 49, 'EUR' => 25]. EUR je zaokruženi ekvivalent
 * (1 EUR = 1,95583 KM).
 *
 * Limiti i funkcije se NE ponavljaju ovdje: čitaju se iz config/plans.php preko `plan_code`. Naziv plana je naziv
 * iz lang/<locale>/plans.php (`plans.names`), bez dodatnih sufiksa.
 *
 * Šema plana:
 *   plan_code      kôd iz config/plans.php (odatle limiti i funkcije)
 *   price          [valuta => iznos|null]; null = "Cijena na upit"
 *   extra_location [valuta => iznos|null] ili null ako se dodatna lokacija ne naplaćuje
 *   trial_days     broj dana probnog perioda ili null
 *   proposed       true = iznos je samo PRIJEDLOG i javno se prikazuje tek uz PRICING_PUBLISH_PROPOSED=true
 */
return [
    'currencies' => [
        'BAM' => ['label' => 'KM'],
        'EUR' => ['label' => '€'],
    ],
    // Zadana valuta po jeziku stranice (isti obrazac kao dental i termini).
    'default_currency' => [
        'bs' => 'BAM', 'sr' => 'BAM', 'sr-Cyrl' => 'BAM', 'hr' => 'EUR', 'en' => 'EUR',
    ],
    'period' => 'month',
    // Kôd preporučenog plana ili null (bez oznake). Ostaje null dok vlasnik ne izabere.
    'recommended' => null,
    // Zastavica za iznose označene `proposed`; zadano ne objavljuje ništa neodlučeno.
    'publish_proposed' => (bool) env('PRICING_PUBLISH_PROPOSED', false),
    // Adresa za upite o cijeni; bez nje se dugme "Javite nam se" ne prikazuje.
    'contact_email' => env('SALES_CONTACT_EMAIL'),
    // Dugme plana kad je cijena postavljena (ruta ili putanja prijave/otvaranja ordinacije).
    'cta_url' => '/practice',
    // Funkcije iz config/plans.php koje kod zaista provodi (EntitlementService::can); ostale se ne navode.
    'show_entitlements' => ['ai_note_draft', 'channel_sms', 'channel_viber', 'channel_whatsapp', 'channel_telegram', 'api_access', 'deposits_packages'],
    // Limiti iz config/plans.php koje kod zaista provodi, redoslijedom prikaza.
    'show_limits' => ['users', 'clinics', 'pharmacies', 'animals', 'owners', 'storage_mb', 'api_keys'],
    'plans' => [
        'basic' => ['plan_code' => 'basic', 'price' => ['BAM' => 39, 'EUR' => 20], 'extra_location' => null, 'trial_days' => null, 'proposed' => false],
        'standard' => ['plan_code' => 'standard', 'price' => ['BAM' => 79, 'EUR' => 40], 'extra_location' => null, 'trial_days' => null, 'proposed' => false],
        'group' => ['plan_code' => 'group', 'price' => ['BAM' => 179, 'EUR' => 92], 'extra_location' => null, 'trial_days' => null, 'proposed' => false],
    ],
];
