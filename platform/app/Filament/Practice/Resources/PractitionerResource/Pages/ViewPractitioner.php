<?php

namespace App\Filament\Practice\Resources\PractitionerResource\Pages;

use App\Filament\Practice\Resources\PractitionerResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewPractitioner extends ViewRecord
{
    protected static string $resource = PractitionerResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\EditAction::make()];
    }
}
