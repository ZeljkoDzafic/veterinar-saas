<?php

namespace App\Filament\Practice\Resources\SurgeryRecords\Pages;

use App\Filament\Practice\Resources\SurgeryRecords\SurgeryRecordResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditSurgeryRecord extends EditRecord
{
    protected static string $resource = SurgeryRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make(), ViewAction::make()];
    }
}
