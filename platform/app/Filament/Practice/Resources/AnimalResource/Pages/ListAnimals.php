<?php

namespace App\Filament\Practice\Resources\AnimalResource\Pages;

use App\Filament\Practice\Resources\AnimalResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAnimals extends ListRecords
{
    protected static string $resource = AnimalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Nova životinja'),
        ];
    }
}
