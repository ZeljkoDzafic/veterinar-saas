<?php

namespace App\Filament\Practice\Resources\PractitionerResource\Pages;

use App\Filament\Practice\Resources\PractitionerResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPractitioners extends ListRecords
{
    protected static string $resource = PractitionerResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
