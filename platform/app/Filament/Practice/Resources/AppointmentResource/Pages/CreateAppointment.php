<?php

namespace App\Filament\Practice\Resources\AppointmentResource\Pages;

use App\Filament\Practice\Resources\AppointmentResource;
use App\Models\Animal;
use Carbon\Carbon;
use Filament\Resources\Pages\CreateRecord;

class CreateAppointment extends CreateRecord
{
    protected static string $resource = AppointmentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = $data['created_by'] ?? auth()->id();
        if (empty($data['owner_id']) && ! empty($data['animal_id'])) {
            $animal = Animal::find($data['animal_id']);
            $data['owner_id'] = $animal?->owner_id;
        }
        if (empty($data['ends_at']) && ! empty($data['starts_at'])) {
            $minutes = (int) ($data['duration_minutes'] ?? 30);
            $data['ends_at'] = Carbon::parse($data['starts_at'])->addMinutes($minutes);
        }
        $data['duration_minutes'] = (int) ($data['duration_minutes'] ?? 30);

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
