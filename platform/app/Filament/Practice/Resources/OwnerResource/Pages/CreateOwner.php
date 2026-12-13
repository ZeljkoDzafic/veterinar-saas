<?php

namespace App\Filament\Practice\Resources\OwnerResource\Pages;

use App\Filament\Practice\Resources\OwnerResource;
use App\Filament\Support\PlanLimitGuard;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateOwner extends CreateRecord
{
    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        // D-01: limit plana je poruka, ne HTTP 500.
        return PlanLimitGuard::run(fn () => parent::handleRecordCreation($data), fn () => $this->halt());
    }

    protected static string $resource = OwnerResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
