<?php

namespace App\Filament\Practice\Resources\OwnerResource\Pages;

use App\Filament\Practice\Resources\AnimalResource;
use App\Filament\Practice\Resources\OwnerResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewOwner extends ViewRecord
{
    protected static string $resource = OwnerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\Action::make('new_animal')
                ->label('Dodaj životinju')
                ->icon('heroicon-o-plus-circle')
                ->url(fn () => AnimalResource::getUrl('create', ['owner' => $this->record->id])),
        ];
    }
}
