<?php

namespace App\Filament\Practice\Resources\HospitalizationRecordResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use App\Filament\Practice\Resources\HospitalizationRecordResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditHospitalizationRecord extends EditRecord
{
    protected static string $resource = HospitalizationRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make(), ViewAction::make()];
    }
}
