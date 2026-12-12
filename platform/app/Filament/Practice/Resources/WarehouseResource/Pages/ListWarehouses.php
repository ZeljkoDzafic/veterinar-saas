<?php

namespace App\Filament\Practice\Resources\WarehouseResource\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Practice\Resources\WarehouseResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListWarehouses extends ListRecords
{
    protected static string $resource = WarehouseResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
