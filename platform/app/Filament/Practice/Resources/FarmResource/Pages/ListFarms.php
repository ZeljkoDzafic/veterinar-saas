<?php

namespace App\Filament\Practice\Resources\FarmResource\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Practice\Resources\FarmResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListFarms extends ListRecords
{
    protected static string $resource = FarmResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
