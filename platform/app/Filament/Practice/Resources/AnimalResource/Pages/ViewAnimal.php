<?php

namespace App\Filament\Practice\Resources\AnimalResource\Pages;

use App\Filament\Practice\Resources\AnimalResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewAnimal extends ViewRecord
{
    protected static string $resource = AnimalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\Action::make('new_encounter')
                ->label('Novi pregled')
                ->icon('heroicon-o-plus-circle')
                ->url(fn () => EncounterResource::getUrl('create', ['animal' => $this->record->id])),
            Actions\Action::make('new_vaccination')
                ->label('Vakcinacija')
                ->icon('heroicon-o-shield-check')
                ->url(fn () => VaccinationResource::getUrl('create', ['animal' => $this->record->id])),
        ];
    }
}
