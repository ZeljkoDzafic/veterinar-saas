<?php

namespace App\Filament\Platform\Resources\OrganizationResource\Pages;

use App\Filament\Platform\Resources\OrganizationResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewOrganization extends ViewRecord
{
    protected static string $resource = OrganizationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\Action::make('switch_to_practice')
                ->label('Otvori Practice panel')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->url(fn () => route('filament.practice.pages.dashboard', ['tenant' => $this->record->id]))
                ->openUrlInNewTab(),
        ];
    }
}
