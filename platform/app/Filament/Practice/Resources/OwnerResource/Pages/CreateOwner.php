<?php

namespace App\Filament\Practice\Resources\OwnerResource\Pages;

use App\Filament\Practice\Resources\OwnerResource;
use App\Filament\Support\HaltsOnPlanLimit;
use Filament\Resources\Pages\CreateRecord;

class CreateOwner extends CreateRecord
{
    use HaltsOnPlanLimit;

    protected static string $resource = OwnerResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
