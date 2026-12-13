<?php

namespace App\Filament\Practice\Resources\ClinicalRecords\Pages;

use App\Filament\Practice\Resources\ClinicalRecords\ClinicalRecordResource;
use App\Models\Encounter;
use Filament\Resources\Pages\CreateRecord;

class CreateClinicalRecord extends CreateRecord
{
    protected static string $resource = ClinicalRecordResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['author_id'] = $data['author_id'] ?? auth()->id();
        if (empty($data['animal_id']) && ! empty($data['encounter_id'])) {
            $enc = Encounter::find($data['encounter_id']);
            $data['animal_id'] = $enc?->animal_id;
        }
        $data['status'] = $data['status'] ?? 'draft';

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
