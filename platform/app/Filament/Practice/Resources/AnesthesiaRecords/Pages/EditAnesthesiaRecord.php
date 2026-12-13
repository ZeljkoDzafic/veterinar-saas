<?php

namespace App\Filament\Practice\Resources\AnesthesiaRecords\Pages;

use App\Filament\Practice\Resources\AnesthesiaRecords\AnesthesiaRecordResource;
use Filament\Resources\Pages\EditRecord;

class EditAnesthesiaRecord extends EditRecord
{
    protected static string $resource = AnesthesiaRecordResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
