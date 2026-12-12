<?php

namespace App\Filament\Practice\Resources\InvoiceResource\Pages;

use Filament\Actions\EditAction;
use App\Filament\Practice\Resources\InvoiceResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewInvoice extends ViewRecord
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
}
