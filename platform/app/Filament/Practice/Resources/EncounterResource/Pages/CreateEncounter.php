<?php

namespace App\Filament\Practice\Resources\EncounterResource\Pages;

use App\Filament\Practice\Resources\EncounterResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEncounter extends CreateRecord
{
    protected static string $resource = EncounterResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
