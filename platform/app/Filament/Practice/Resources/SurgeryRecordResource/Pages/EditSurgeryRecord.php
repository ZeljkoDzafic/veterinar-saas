<?php

namespace App\Filament\Practice\Resources\SurgeryRecordResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use App\Filament\Practice\Resources\SurgeryRecordResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSurgeryRecord extends EditRecord
{
    protected static string $resource = SurgeryRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make(), ViewAction::make()];
    }
}
