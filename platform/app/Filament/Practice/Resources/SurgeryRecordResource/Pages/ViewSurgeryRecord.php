<?php

namespace App\Filament\Practice\Resources\SurgeryRecordResource\Pages;

use Filament\Actions\EditAction;
use App\Filament\Practice\Resources\SurgeryRecordResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewSurgeryRecord extends ViewRecord
{
    protected static string $resource = SurgeryRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
}
