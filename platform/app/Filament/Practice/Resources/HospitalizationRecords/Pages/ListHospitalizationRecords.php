<?php

namespace App\Filament\Practice\Resources\HospitalizationRecords\Pages;

use App\Filament\Practice\Resources\HospitalizationRecords\HospitalizationRecordResource;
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
