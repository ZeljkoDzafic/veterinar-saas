<?php

namespace App\Filament\Practice\Resources\Vaccinations\Pages;

use App\Filament\Practice\Resources\Vaccinations\VaccinationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListVaccinations extends ListRecords
{
    protected static string $resource = VaccinationResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
