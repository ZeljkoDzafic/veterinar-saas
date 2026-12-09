<?php

namespace App\Filament\Practice\Resources\EmergencyCaseResource\Pages;

use App\Filament\Practice\Resources\EmergencyCaseResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListEmergencyCases extends ListRecords
{
    protected static string $resource = EmergencyCaseResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
