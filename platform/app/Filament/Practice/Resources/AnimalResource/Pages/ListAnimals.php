<?php

namespace App\Filament\Practice\Resources\AnimalResource\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Practice\Resources\AnimalResource;
use Filament\Actions;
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
