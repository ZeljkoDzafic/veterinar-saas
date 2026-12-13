<?php

namespace App\Filament\Practice\Resources\AnimalResource\Pages;

use App\Filament\Practice\Resources\AnimalResource;
use App\Filament\Support\HaltsOnPlanLimit;
use Filament\Resources\Pages\CreateRecord;

class CreateAnimal extends CreateRecord
{
    use HaltsOnPlanLimit;

    protected static string $resource = AnimalResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
