<?php

namespace App\Filament\Practice\Resources\Invoices\Pages;

use App\Filament\Practice\Resources\Invoices\InvoiceResource;
use Filament\Resources\Pages\CreateRecord;

class CreateInvoice extends CreateRecord
{
    protected static string $resource = InvoiceResource::class;
}
