<?php

namespace App\Filament\Practice\Resources\ServiceResource\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Practice\Resources\ServiceResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListServices extends ListRecords
{
    protected static string $resource = ServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
