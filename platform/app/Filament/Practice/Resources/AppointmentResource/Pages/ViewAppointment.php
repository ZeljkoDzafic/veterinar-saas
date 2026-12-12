<?php

namespace App\Filament\Practice\Resources\AppointmentResource\Pages;

use Filament\Actions\EditAction;
use App\Filament\Practice\Resources\AppointmentResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewAppointment extends ViewRecord
{
    protected static string $resource = AppointmentResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
}
