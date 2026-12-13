<?php

namespace App\Filament\Practice\Resources\Consents\Pages;

use App\Filament\Practice\Resources\Consents\ConsentResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewConsent extends ViewRecord
{
    protected static string $resource = ConsentResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
}
