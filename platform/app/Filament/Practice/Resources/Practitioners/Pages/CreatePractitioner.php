<?php

namespace App\Filament\Practice\Resources\Practitioners\Pages;

use App\Filament\Practice\Resources\Practitioners\PractitionerResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePractitioner extends CreateRecord
{
    protected static string $resource = PractitionerResource::class;
}
