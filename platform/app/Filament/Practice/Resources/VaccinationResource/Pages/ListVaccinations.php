<?php

namespace App\Filament\Practice\Resources\VaccinationResource\Pages;

use App\Filament\Practice\Resources\VaccinationResource;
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
