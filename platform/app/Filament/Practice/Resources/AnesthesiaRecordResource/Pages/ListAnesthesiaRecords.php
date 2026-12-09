<?php

namespace App\Filament\Practice\Resources\AnesthesiaRecordResource\Pages;

use App\Filament\Practice\Resources\AnesthesiaRecordResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListAnesthesiaRecords extends ListRecords
{
    protected static string $resource = AnesthesiaRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Novi anestezija zapis'),
        ];
    }
}
