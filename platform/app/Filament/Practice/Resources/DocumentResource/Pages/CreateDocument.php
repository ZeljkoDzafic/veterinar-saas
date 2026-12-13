<?php

namespace App\Filament\Practice\Resources\DocumentResource\Pages;

use App\Filament\Practice\Resources\DocumentResource;
use App\Filament\Support\HaltsOnPlanLimit;
use Filament\Resources\Pages\CreateRecord;

class CreateDocument extends CreateRecord
{
    use HaltsOnPlanLimit;

    protected static string $resource = DocumentResource::class;
}
