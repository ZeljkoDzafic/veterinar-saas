<?php

namespace App\Filament\Practice\Resources\LabSamples\Pages;

use App\Filament\Practice\Resources\LabSamples\LabSampleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLabSample extends EditRecord
{
    protected static string $resource = LabSampleResource::class;

    protected function getHeaderActions(): array
    {
        return [LabSampleResource::attachPdfAction(), DeleteAction::make()];
    }
}
