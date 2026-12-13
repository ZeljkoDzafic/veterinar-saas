<?php

namespace App\Filament\Practice\Resources\Animals\Pages;

use App\Filament\Practice\Resources\Animals\AnimalResource;
use App\Filament\Practice\Resources\Encounters\EncounterResource;
use App\Filament\Practice\Resources\Vaccinations\VaccinationResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewAnimal extends ViewRecord
{
    protected static string $resource = AnimalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            Action::make('new_encounter')
                ->label('Novi pregled')
                ->icon('heroicon-o-plus-circle')
                ->url(fn () => EncounterResource::getUrl('create', ['animal' => $this->record->id])),
            Action::make('new_vaccination')
                ->label('Vakcinacija')
                ->icon('heroicon-o-shield-check')
                ->url(fn () => VaccinationResource::getUrl('create', ['animal' => $this->record->id])),
        ];
    }
}
