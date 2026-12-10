<?php

use App\Domain\Billing\Fiscalization\Adapters\FbiAdapter;
use App\Domain\Billing\Fiscalization\Adapters\MkAdapter;
use App\Domain\Billing\Fiscalization\Adapters\RsAdapter;
use App\Domain\Billing\Fiscalization\Adapters\SerbiaAdapter;

return [
    'default' => env('FISCALIZATION_DEFAULT', 'fbi'),
    'jurisdictions' => [
        'fbi' => [
            'name' => 'Federacija BiH',
            // Fail-closed: no jurisdiction is active until the owner confirms a certified sandbox (NEPOTVRDJENO).
            'enabled' => (bool) env('FISCALIZATION_FBI_ENABLED', false),
            'class' => FbiAdapter::class,
            'endpoint' => env('FISCALIZATION_FBI_ENDPOINT', 'https://fiskalizacija.fbi.gov.ba'),
            'cert' => env('FISCALIZATION_FBI_CERT'),
            'key' => env('FISCALIZATION_FBI_KEY'),
            'ca_cert' => env('FISCALIZATION_FBI_CA_CERT'),
            'test_mode' => (bool) env('FISCALIZATION_FBI_TEST', true),
        ],
        'rs' => [
            'name' => 'Republika Srpska',
            // Fail-closed: no jurisdiction is active until the owner confirms a certified sandbox (NEPOTVRDJENO).
            'enabled' => (bool) env('FISCALIZATION_RS_ENABLED', false),
            'class' => RsAdapter::class,
            'endpoint' => env('FISCALIZATION_RS_ENDPOINT', 'https://fiskalizacija.poreska-uprava.rs'),
            'cert' => env('FISCALIZATION_RS_CERT'),
            'key' => env('FISCALIZATION_RS_KEY'),
            'ca_cert' => env('FISCALIZATION_RS_CA_CERT'),
            'test_mode' => (bool) env('FISCALIZATION_RS_TEST', true),
        ],
        'serbia' => [
            'name' => 'Srbija',
            // Fail-closed: no jurisdiction is active until the owner confirms a certified sandbox (NEPOTVRDJENO).
            'enabled' => (bool) env('FISCALIZATION_SERBIA_ENABLED', false),
            'class' => SerbiaAdapter::class,
            'endpoint' => env('FISCALIZATION_SERBIA_ENDPOINT', 'https://efiskalizacija.poreska.gov.rs'),
            'cert' => env('FISCALIZATION_SERBIA_CERT'),
            'key' => env('FISCALIZATION_SERBIA_KEY'),
            'ca_cert' => env('FISCALIZATION_SERBIA_CA_CERT'),
            'test_mode' => (bool) env('FISCALIZATION_SERBIA_TEST', true),
        ],
        'mk' => [
            'name' => 'Severna Makedonija',
            // Fail-closed: no jurisdiction is active until the owner confirms a certified sandbox (NEPOTVRDJENO).
            'enabled' => (bool) env('FISCALIZATION_MK_ENABLED', false),
            'class' => MkAdapter::class,
            'endpoint' => env('FISCALIZATION_MK_ENDPOINT', 'https://fiskalizacija.davki.gov.mk'),
            'cert' => env('FISCALIZATION_MK_CERT'),
            'key' => env('FISCALIZATION_MK_KEY'),
            'ca_cert' => env('FISCALIZATION_MK_CA_CERT'),
            'test_mode' => (bool) env('FISCALIZATION_MK_TEST', true),
        ],
    ],
    'fail_closed' => true,
    // Fiscal payloads never carry animal names, diagnoses or drug names.
    'neutral_line_item_name' => 'Usluga',
    'payload_allowlist' => [
        'service_code',
        'service_name',
        'quantity',
        'unit_price',
        'vat_rate',
        'total',
    ],
];
