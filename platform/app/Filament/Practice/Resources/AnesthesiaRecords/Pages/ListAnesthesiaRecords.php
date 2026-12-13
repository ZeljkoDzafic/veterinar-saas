<?php

namespace App\Filament\Practice\Resources\AnesthesiaRecords\Pages;

use App\Filament\Practice\Resources\AnesthesiaRecords\AnesthesiaRecordResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAnesthesiaRecords extends ListRecords
{
    protected static string $resource = AnesthesiaRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Novi anestezija zapis'),
        ];
    }
}
