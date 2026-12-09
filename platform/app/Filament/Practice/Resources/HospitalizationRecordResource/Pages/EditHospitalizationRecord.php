<?php

namespace App\Filament\Practice\Resources\HospitalizationRecordResource\Pages;

use App\Filament\Practice\Resources\HospitalizationRecordResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditHospitalizationRecord extends EditRecord
{
    protected static string $resource = HospitalizationRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make(), Actions\ViewAction::make()];
    }
}
