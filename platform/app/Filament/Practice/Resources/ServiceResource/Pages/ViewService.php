<?php

namespace App\Filament\Practice\Resources\ServiceResource\Pages;

use Filament\Actions\EditAction;
use App\Filament\Practice\Resources\ServiceResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewService extends ViewRecord
{
    protected static string $resource = ServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
}
