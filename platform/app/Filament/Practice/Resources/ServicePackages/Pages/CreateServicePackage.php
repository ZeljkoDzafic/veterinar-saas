<?php

namespace App\Filament\Practice\Resources\ServicePackages\Pages;

use App\Filament\Practice\Resources\ServicePackages\ServicePackageResource;
use Filament\Resources\Pages\CreateRecord;

class CreateServicePackage extends CreateRecord
{
    protected static string $resource = ServicePackageResource::class;
}
