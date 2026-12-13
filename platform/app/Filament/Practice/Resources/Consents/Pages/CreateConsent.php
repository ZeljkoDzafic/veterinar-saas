<?php

namespace App\Filament\Practice\Resources\Consents\Pages;

use App\Filament\Practice\Resources\Consents\ConsentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateConsent extends CreateRecord
{
    protected static string $resource = ConsentResource::class;
}
