<?php

namespace App\Filament\Practice\Resources\SurgeryRecords\Pages;

use App\Filament\Practice\Resources\SurgeryRecords\SurgeryRecordResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewSurgeryRecord extends ViewRecord
{
    protected static string $resource = SurgeryRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
}
