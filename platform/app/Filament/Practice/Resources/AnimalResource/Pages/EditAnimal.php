<?php

namespace App\Filament\Practice\Resources\AnimalResource\Pages;

use App\Filament\Practice\Resources\AnimalResource;
use Filament\Resources\Pages\EditRecord;

class EditAnimal extends EditRecord
{
    protected static string $resource = AnimalResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
