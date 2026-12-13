<?php

namespace App\Filament\Practice\Resources\Vaccinations\Pages;

use App\Filament\Practice\Resources\Vaccinations\VaccinationResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewVaccination extends ViewRecord
{
    protected static string $resource = VaccinationResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
}
