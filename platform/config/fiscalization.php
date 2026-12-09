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
            'class' => FbiAdapter::class,
            'endpoint' => env('FISCALIZATION_FBI_ENDPOINT', 'https://fiskalizacija.fbi.gov.ba'),
            'cert' => env('FISCALIZATION_FBI_CERT'),
            'key' => env('FISCALIZATION_FBI_KEY'),
            'ca_cert' => env('FISCALIZATION_FBI_CA_CERT'),
            'test_mode' => (bool) env('FISCALIZATION_FBI_TEST', true),
        ],
        'rs' => [
            'name' => 'Republika Srpska',
            'class' => RsAdapter::class,
            'endpoint' => env('FISCALIZATION_RS_ENDPOINT', 'https://fiskalizacija.poreska-uprava.rs'),
            'cert' => env('FISCALIZATION_RS_CERT'),
            'key' => env('FISCALIZATION_RS_KEY'),
            'ca_cert' => env('FISCALIZATION_RS_CA_CERT'),
            'test_mode' => (bool) env('FISCALIZATION_RS_TEST', true),
        ],
        'serbia' => [
            'name' => 'Srbija',
            'class' => SerbiaAdapter::class,
            'endpoint' => env('FISCALIZATION_SERBIA_ENDPOINT', 'https://efiskalizacija.poreska.gov.rs'),
            'cert' => env('FISCALIZATION_SERBIA_CERT'),
            'key' => env('FISCALIZATION_SERBIA_KEY'),
            'ca_cert' => env('FISCALIZATION_SERBIA_CA_CERT'),
            'test_mode' => (bool) env('FISCALIZATION_SERBIA_TEST', true),
        ],
        'mk' => [
            'name' => 'Severna Makedonija',
            'class' => MkAdapter::class,
            'endpoint' => env('FISCALIZATION_MK_ENDPOINT', 'https://fiskalizacija.davki.gov.mk'),
            'cert' => env('FISCALIZATION_MK_CERT'),
            'key' => env('FISCALIZATION_MK_KEY'),
            'ca_cert' => env('FISCALIZATION_MK_CA_CERT'),
            'test_mode' => (bool) env('FISCALIZATION_MK_TEST', true),
        ],
    ],
    'fail_closed' => true,
    'payload_allowlist' => [
        'service_code',
        'service_name',
        'quantity',
        'unit_price',
        'vat_rate',
        'total',
    ],
];
