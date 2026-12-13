<?php

namespace App\Filament\Practice\Resources\Documents\Pages;

use App\Filament\Practice\Resources\Documents\DocumentResource;
use App\Filament\Support\PlanLimitGuard;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateDocument extends CreateRecord
{
    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        // D-01: limit plana je poruka, ne HTTP 500.
        return PlanLimitGuard::run(fn () => parent::handleRecordCreation($data), fn () => $this->halt());
    }

    protected static string $resource = DocumentResource::class;
}
