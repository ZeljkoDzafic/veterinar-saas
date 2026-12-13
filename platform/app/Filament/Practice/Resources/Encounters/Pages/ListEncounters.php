<?php

namespace App\Filament\Practice\Resources\Encounters\Pages;

use App\Filament\Practice\Resources\Encounters\EncounterResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEncounters extends ListRecords
{
    protected static string $resource = EncounterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Novi pregled'),
        ];
    }
}
