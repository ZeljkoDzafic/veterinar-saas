<?php

namespace App\Filament\Practice\Resources\SurgeryRecordResource\Pages;

use App\Filament\Practice\Resources\SurgeryRecordResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSurgeryRecord extends EditRecord
{
    protected static string $resource = SurgeryRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make(), Actions\ViewAction::make()];
    }
}
