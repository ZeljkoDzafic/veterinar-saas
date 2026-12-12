<?php

namespace App\Filament\Practice\Resources\EncounterResource\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Practice\Resources\EncounterResource;
use Filament\Actions;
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
