<?php

namespace App\Filament\Practice\Resources\Consents\Pages;

use App\Filament\Practice\Resources\Consents\ConsentResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditConsent extends EditRecord
{
    protected static string $resource = ConsentResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make(), ViewAction::make()];
    }
}
