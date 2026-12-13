<?php

namespace App\Filament\Practice\Resources\Appointments\Pages;

use App\Filament\Practice\Resources\Appointments\AppointmentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAppointments extends ListRecords
{
    protected static string $resource = AppointmentResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Novi termin')];
    }
}
