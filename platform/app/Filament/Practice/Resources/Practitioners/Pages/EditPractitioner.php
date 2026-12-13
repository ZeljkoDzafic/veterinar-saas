<?php

namespace App\Filament\Practice\Resources\Practitioners\Pages;

use App\Filament\Practice\Resources\Practitioners\PractitionerResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditPractitioner extends EditRecord
{
    protected static string $resource = PractitionerResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make(), ViewAction::make()];
    }
}
