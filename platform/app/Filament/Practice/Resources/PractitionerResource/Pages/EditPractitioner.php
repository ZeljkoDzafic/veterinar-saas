<?php

namespace App\Filament\Practice\Resources\PractitionerResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use App\Filament\Practice\Resources\PractitionerResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPractitioner extends EditRecord
{
    protected static string $resource = PractitionerResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make(), ViewAction::make()];
    }
}
