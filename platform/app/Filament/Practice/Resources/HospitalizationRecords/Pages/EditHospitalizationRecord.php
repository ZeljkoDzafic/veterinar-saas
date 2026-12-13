<?php

namespace App\Filament\Practice\Resources\HospitalizationRecords\Pages;

use App\Filament\Practice\Resources\HospitalizationRecords\HospitalizationRecordResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditHospitalizationRecord extends EditRecord
{
    protected static string $resource = HospitalizationRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make(), ViewAction::make()];
    }
}
