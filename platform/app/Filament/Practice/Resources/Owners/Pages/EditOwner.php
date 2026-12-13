<?php

namespace App\Filament\Practice\Resources\Owners\Pages;

use App\Filament\Practice\Resources\Owners\OwnerResource;
use Filament\Resources\Pages\EditRecord;

class EditOwner extends EditRecord
{
    protected static string $resource = OwnerResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
