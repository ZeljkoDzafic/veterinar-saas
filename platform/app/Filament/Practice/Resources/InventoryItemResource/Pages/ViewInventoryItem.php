<?php

namespace App\Filament\Practice\Resources\InventoryItemResource\Pages;

use Filament\Actions\EditAction;
use App\Filament\Practice\Resources\InventoryItemResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewInventoryItem extends ViewRecord
{
    protected static string $resource = InventoryItemResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
}
