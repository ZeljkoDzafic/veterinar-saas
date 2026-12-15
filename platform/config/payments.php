<?php

/*
|--------------------------------------------------------------------------
| Naplata PRETPLATE platforme (ambulanta -> platforma)
|--------------------------------------------------------------------------
|
| Izbor nacina naplate je iskljucivo konfiguracija: PAYMENTS_DRIVER=manual|monri|stripe (vidi docs/PAYMENTS.md).
|   manual (zadano) - uplatnica/virman + rucna potvrda platformskog admina; trazi samo podatke primaoca i racun banke
|   monri           - kartice (Monri WebPay, VLASTITI merchant platforme); aktivan samo uz PAYMENTS_MONRI_* kljuceve
|   stripe          - kartice (Stripe Checkout preko stripe-php); aktivan samo uz PAYMENTS_STRIPE_SECRET_KEY + PAYMENTS_STRIPE_WEBHOOK_SECRET
| Nepoznat ili neaktivan driver ne aktivira nista (fail-closed). Ovo NIJE naplata racuna vlasnika ambulanti (config/deposits.php, PaymentGateway za depozite).
|
| Cijene se ne izmisljaju: iznos naloga je PAYMENTS_SUBSCRIPTION_AMOUNT_<PLAN>_MINOR ako je postavljen, inace `price` iz config/pricing.php (preporuka
| vlasnika, nije konacna odluka) u valuti PAYMENTS_SUBSCRIPTION_CURRENCY. Bez izvora cijene nalog se ne izdaje.
*/

return [
    'driver' => env('PAYMENTS_DRIVER', 'manual'),

    'currency' => env('PAYMENTS_SUBSCRIPTION_CURRENCY', 'BAM'),

    // Opcioni prepis iznosa po planu u minor jedinicama (npr. 3900 = 39,00).
    'amount_minor' => [
        'basic' => env('PAYMENTS_SUBSCRIPTION_AMOUNT_BASIC_MINOR'),
        'standard' => env('PAYMENTS_SUBSCRIPTION_AMOUNT_STANDARD_MINOR'),
        'group' => env('PAYMENTS_SUBSCRIPTION_AMOUNT_GROUP_MINOR'),
    ],

    // Rucno placanje: primalac je platforma (LEGAL_COMPANY_*), racun banke iz okruzenja.
    'manual' => [
        'bank_name' => env('PAYMENTS_MANUAL_BANK_NAME'),
        'bank_account' => env('PAYMENTS_MANUAL_BANK_ACCOUNT'),
        'due_days' => (int) env('PAYMENTS_MANUAL_DUE_DAYS', 7),
        'reminder_days_before' => (int) env('PAYMENTS_MANUAL_REMINDER_DAYS_BEFORE', 2),
    ],

    'company' => [
        'legal_name' => env('LEGAL_COMPANY_LEGAL_NAME'),
        'address' => env('LEGAL_COMPANY_ADDRESS'),
        'tax_id' => env('LEGAL_COMPANY_TAX_ID'),
    ],

    // Stripe Checkout za PRETPLATU (kljucevi platforme; razliciti od STRIPE_WEBHOOK_SECRET za naplatu racuna). [PROVJERA] naspram Stripe sandboxa.
    'stripe' => [
        'secret_key' => env('PAYMENTS_STRIPE_SECRET_KEY'),
        'webhook_secret' => env('PAYMENTS_STRIPE_WEBHOOK_SECRET'),
        'tolerance_seconds' => (int) env('PAYMENTS_STRIPE_WEBHOOK_TOLERANCE', 300),
    ],

    // Monri WebPay za PRETPLATU (merchant platforme). [PROVJERA] naspram Monri sandboxa.
    'monri' => [
        'authenticity_token' => env('PAYMENTS_MONRI_AUTHENTICITY_TOKEN'),
        'merchant_key' => env('PAYMENTS_MONRI_MERCHANT_KEY'),
        'base_url' => rtrim((string) env('PAYMENTS_MONRI_BASE_URL', 'https://ipgtest.monri.com'), '/'),
        'transaction_type' => env('PAYMENTS_MONRI_TRANSACTION_TYPE', 'purchase'),
    ],
];
