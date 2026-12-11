<?php

namespace App\Filament\Practice\Resources\LabSampleResource\Pages;

use App\Filament\Practice\Resources\LabSampleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLabSamples extends ListRecords
{
    protected static string $resource = LabSampleResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
