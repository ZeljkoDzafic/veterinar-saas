<?php

namespace App\Filament\Practice\Resources\PromoBannerResource\Pages;

use App\Filament\Practice\Resources\PromoBannerResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPromoBanners extends ListRecords
{
    protected static string $resource = PromoBannerResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
