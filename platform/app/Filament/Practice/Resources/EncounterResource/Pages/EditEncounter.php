<?php

namespace App\Filament\Practice\Resources\EncounterResource\Pages;

use App\Filament\Practice\Resources\EncounterResource;
use Filament\Resources\Pages\EditRecord;

class EditEncounter extends EditRecord
{
    protected static string $resource = EncounterResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
