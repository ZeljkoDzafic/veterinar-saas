<?php

namespace App\Filament\Practice\Resources\AppointmentDeposits\Pages;

use App\Filament\Practice\Resources\AppointmentDeposits\AppointmentDepositResource;
use Filament\Resources\Pages\ListRecords;

class ListAppointmentDeposits extends ListRecords
{
    protected static string $resource = AppointmentDepositResource::class;
}
