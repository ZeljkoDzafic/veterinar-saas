<?php

namespace App\Filament\Practice\Resources\Animals\Pages;

use App\Filament\Practice\Resources\Animals\AnimalResource;
use App\Filament\Practice\Support\MicrochipNotices;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;

class ListAnimals extends ListRecords
{
    protected static string $resource = AnimalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('chipSearch')
                ->label(__('registry.search.action'))
                ->icon('heroicon-o-magnifying-glass')
                ->color('gray')
                ->modalDescription(__('registry.search.help'))
                ->schema([TextInput::make('microchip')->label(__('registry.search.field'))->required()->maxLength(30)])
                ->action(fn (array $data) => MicrochipNotices::search((string) $data['microchip'])),
            CreateAction::make()
                ->label('Nova životinja'),
        ];
    }
}
