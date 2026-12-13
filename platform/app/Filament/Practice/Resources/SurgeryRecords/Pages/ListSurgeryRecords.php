<?php

namespace App\Filament\Practice\Resources\SurgeryRecords\Pages;

use App\Filament\Practice\Resources\SurgeryRecords\SurgeryRecordResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSurgeryRecords extends ListRecords
{
    protected static string $resource = SurgeryRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
