<?php

namespace App\Filament\Practice\Resources\ClinicalRecordResource\Pages;

use App\Filament\Practice\Resources\ClinicalRecordResource;
use Filament\Resources\Pages\EditRecord;

class EditClinicalRecord extends EditRecord
{
    protected static string $resource = ClinicalRecordResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
