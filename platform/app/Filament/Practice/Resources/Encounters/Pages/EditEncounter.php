<?php

namespace App\Filament\Practice\Resources\Encounters\Pages;

use App\Filament\Practice\Resources\Encounters\EncounterResource;
use Filament\Resources\Pages\EditRecord;

class EditEncounter extends EditRecord
{
    protected static string $resource = EncounterResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
