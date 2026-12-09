<?php

namespace App\Filament\Practice\Resources\EmergencyCaseResource\Pages;

use App\Filament\Practice\Resources\EmergencyCaseResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewEmergencyCase extends ViewRecord
{
    protected static string $resource = EmergencyCaseResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\EditAction::make()];
    }
}
