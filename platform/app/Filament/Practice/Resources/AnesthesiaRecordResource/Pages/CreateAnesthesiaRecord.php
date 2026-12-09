<?php

namespace App\Filament\Practice\Resources\AnesthesiaRecordResource\Pages;

use App\Filament\Practice\Resources\AnesthesiaRecordResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAnesthesiaRecord extends CreateRecord
{
    protected static string $resource = AnesthesiaRecordResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
