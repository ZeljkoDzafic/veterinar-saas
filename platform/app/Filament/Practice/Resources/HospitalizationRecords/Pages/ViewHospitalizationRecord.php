<?php

namespace App\Filament\Practice\Resources\HospitalizationRecords\Pages;

use App\Filament\Practice\Resources\HospitalizationRecords\HospitalizationRecordResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewHospitalizationRecord extends ViewRecord
{
    protected static string $resource = HospitalizationRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
}
