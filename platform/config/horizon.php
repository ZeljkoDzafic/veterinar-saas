<?php

use App\Jobs\ProcessAppointmentReminder;
use App\Jobs\ProcessEmergencyRouting;
use App\Jobs\SendVaccinationReminder;

return [
    'use' => 'default',
    'path' => 'horizon',
    'domain' => env('HORIZON_DOMAIN', null),
    'prefix' => 'horizon:',
    'middleware' => ['web', 'auth'],
    'waits' => [
        'redis:default' => 30,
    ],
    'trim' => [
        'recent' => 60,
        'completed' => 60,
        'recent_failed' => 10080,
        'failed' => 10080,
        'monitored' => 10080,
    ],
    'metrics' => [
        'trim_snapshots' => [
            'job' => 24 * 7,
            'queue' => 24 * 7,
        ],
    ],
    'environments' => [
        'production' => [
            'supervisor-1' => [
                'connection' => 'redis',
                'queue' => ['high', 'default', 'low'],
                'balance' => 'auto',
                'processes' => 10,
                'tries' => 3,
                'timeout' => 120,
                'nice' => 0,
            ],
            'supervisor-reminders' => [
                'connection' => 'redis',
                'queue' => ['reminders'],
                'balance' => 'auto',
                'processes' => 3,
                'tries' => 1,
                'timeout' => 60,
            ],
            'supervisor-emergency' => [
                'connection' => 'redis',
                'queue' => ['emergency'],
                'balance' => 'auto',
                'processes' => 2,
                'tries' => 1,
                'timeout' => 30,
            ],
        ],
        'local' => [
            'supervisor-1' => [
                'connection' => 'redis',
                'queue' => ['high', 'default', 'low'],
                'balance' => 'simple',
                'processes' => 3,
                'tries' => 3,
            ],
        ],
    ],
    'jobs' => [
        ProcessAppointmentReminder::class => ['queue' => 'reminders'],
        SendVaccinationReminder::class => ['queue' => 'reminders'],
        ProcessEmergencyRouting::class => ['queue' => 'emergency'],
    ],
];
