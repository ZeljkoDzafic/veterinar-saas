<?php

namespace App\Filament\Practice\Resources\Vaccinations\Pages;

use App\Filament\Practice\Resources\Vaccinations\VaccinationResource;
use App\Models\Animal;
use Filament\Resources\Pages\CreateRecord;

class CreateVaccination extends CreateRecord
{
    protected static string $resource = VaccinationResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['owner_id']) && ! empty($data['animal_id'])) {
            $animal = Animal::find($data['animal_id']);
            $data['owner_id'] = $animal?->owner_id;
        }
        $data['administered_by'] = $data['administered_by'] ?? auth()->id();
        if (empty($data['administered_at'])) {
            $data['administered_at'] = now();
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
