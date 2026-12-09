<?php

namespace App\Filament\Practice\Resources\SurgeryRecordResource\Pages;

use App\Filament\Practice\Resources\SurgeryRecordResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSurgeryRecords extends ListRecords
{
    protected static string $resource = SurgeryRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
