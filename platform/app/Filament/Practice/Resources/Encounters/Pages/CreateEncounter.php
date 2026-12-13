<?php

namespace App\Filament\Practice\Resources\Encounters\Pages;

use App\Filament\Practice\Resources\Encounters\EncounterResource;
use App\Models\Animal;
use Filament\Resources\Pages\CreateRecord;

class CreateEncounter extends CreateRecord
{
    protected static string $resource = EncounterResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['owner_id']) && ! empty($data['animal_id'])) {
            $animal = Animal::find($data['animal_id']);
            $data['owner_id'] = $animal?->owner_id;
        }
        if (empty($data['started_at'])) {
            $data['started_at'] = now();
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
