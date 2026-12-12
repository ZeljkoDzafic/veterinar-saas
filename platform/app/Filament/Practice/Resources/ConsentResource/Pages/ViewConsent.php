<?php

namespace App\Filament\Practice\Resources\ConsentResource\Pages;

use Filament\Actions\EditAction;
use App\Filament\Practice\Resources\ConsentResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewConsent extends ViewRecord
{
    protected static string $resource = ConsentResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
}
