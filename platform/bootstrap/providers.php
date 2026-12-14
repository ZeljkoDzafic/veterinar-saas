<?php

use App\Providers\AppServiceProvider;
use App\Providers\AuditServiceProvider;
use App\Providers\AuthorizationServiceProvider;
use App\Providers\Filament\PlatformPanelProvider;
use App\Providers\Filament\PracticePanelProvider;
use App\Providers\TenancyServiceProvider;
use App\Support\Geo\GeoServiceProvider;
use App\Support\MailRotation\MailRotationServiceProvider;

return [
    AppServiceProvider::class,
    TenancyServiceProvider::class,
    AuthorizationServiceProvider::class,
    AuditServiceProvider::class,
    PracticePanelProvider::class,
    PlatformPanelProvider::class,
    MailRotationServiceProvider::class,
    GeoServiceProvider::class,
];
