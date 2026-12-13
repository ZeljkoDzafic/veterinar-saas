<?php

namespace App\Filament\Practice\Resources\Rooms\Pages;

use App\Filament\Practice\Resources\Rooms\RoomResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRooms extends ListRecords
{
    protected static string $resource = RoomResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
