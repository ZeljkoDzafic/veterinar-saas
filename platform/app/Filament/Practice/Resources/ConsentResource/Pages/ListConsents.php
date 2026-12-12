<?php

namespace App\Filament\Practice\Resources\ConsentResource\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Practice\Resources\ConsentResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListConsents extends ListRecords
{
    protected static string $resource = ConsentResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
