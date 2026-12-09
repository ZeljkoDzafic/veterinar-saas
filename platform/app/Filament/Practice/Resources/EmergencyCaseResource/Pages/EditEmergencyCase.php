<?php

namespace App\Filament\Practice\Resources\EmergencyCaseResource\Pages;

use App\Filament\Practice\Resources\EmergencyCaseResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditEmergencyCase extends EditRecord
{
    protected static string $resource = EmergencyCaseResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make(), Actions\ViewAction::make()];
    }
}
