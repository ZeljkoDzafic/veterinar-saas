<?php

namespace App\Filament\Practice\Resources\HospitalizationRecordResource\Pages;

use App\Filament\Practice\Resources\HospitalizationRecordResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHospitalizationRecords extends ListRecords
{
    protected static string $resource = HospitalizationRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
