<?php

namespace App\Filament\Practice\Resources\InventoryItems\Pages;

use App\Filament\Practice\Resources\InventoryItems\InventoryItemResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditInventoryItem extends EditRecord
{
    protected static string $resource = InventoryItemResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make(), ViewAction::make()];
    }
}
