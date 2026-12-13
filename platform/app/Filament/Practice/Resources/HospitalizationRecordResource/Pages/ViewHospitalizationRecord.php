<?php

namespace App\Filament\Practice\Resources\HospitalizationRecordResource\Pages;

use App\Filament\Practice\Resources\HospitalizationRecordResource;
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
