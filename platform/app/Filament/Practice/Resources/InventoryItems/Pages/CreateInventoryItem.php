<?php

namespace App\Filament\Practice\Resources\InventoryItems\Pages;

use App\Filament\Practice\Resources\InventoryItems\InventoryItemResource;
use Filament\Resources\Pages\CreateRecord;

class CreateInventoryItem extends CreateRecord
{
    protected static string $resource = InventoryItemResource::class;
}
