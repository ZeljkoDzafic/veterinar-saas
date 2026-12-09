<?php

namespace App\Filament\Practice\Resources\VaccinationResource\Pages;

use App\Filament\Practice\Resources\VaccinationResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditVaccination extends EditRecord
{
    protected static string $resource = VaccinationResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make(), Actions\ViewAction::make()];
    }
}
