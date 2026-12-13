<?php

namespace App\Filament\Practice\Resources\ClinicalRecords\Pages;

use App\Filament\Practice\Resources\ClinicalRecords\ClinicalRecordResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListClinicalRecords extends ListRecords
{
    protected static string $resource = ClinicalRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Novi klinički zapis'),
        ];
    }
}
