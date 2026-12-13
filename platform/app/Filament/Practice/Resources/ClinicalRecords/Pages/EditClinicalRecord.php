<?php

namespace App\Filament\Practice\Resources\ClinicalRecords\Pages;

use App\Filament\Practice\Resources\ClinicalRecords\ClinicalRecordResource;
use Filament\Resources\Pages\EditRecord;

class EditClinicalRecord extends EditRecord
{
    protected static string $resource = ClinicalRecordResource::class;

    // Ustav §4: potpisan zapis se ne uređuje — ispravka je nova verzija.
    // EditAction je skriven u listi/pogledu; ovdje se zatvara i direktan URL.
    public function mount(int|string $record): void
    {
        parent::mount($record);

        abort_if($this->record->status !== 'draft', 403, 'Potpisan klinički zapis se ne može uređivati. Koristite akciju Ispravi.');
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
