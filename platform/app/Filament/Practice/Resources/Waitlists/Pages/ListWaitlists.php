<?php

namespace App\Filament\Practice\Resources\Waitlists\Pages;

use App\Filament\Practice\Resources\Waitlists\WaitlistResource;
use Filament\Resources\Pages\ListRecords;

class ListWaitlists extends ListRecords
{
    protected static string $resource = WaitlistResource::class;
}
