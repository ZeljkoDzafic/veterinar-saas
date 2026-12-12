<?php

namespace App\Filament\Practice\Resources\ConsentResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use App\Filament\Practice\Resources\ConsentResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditConsent extends EditRecord
{
    protected static string $resource = ConsentResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make(), ViewAction::make()];
    }
}
