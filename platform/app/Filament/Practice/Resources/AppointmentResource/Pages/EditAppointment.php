<?php

namespace App\Filament\Practice\Resources\AppointmentResource\Pages;

use Filament\Actions\DeleteAction;
use RuntimeException;
use App\Domain\Scheduling\Exceptions\BookingConflictException;
use App\Domain\Scheduling\Exceptions\MissingRequiredResourceException;
use App\Filament\Practice\Resources\AppointmentResource;
use App\Services\SchedulingService;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditAppointment extends EditRecord
{
    protected static string $resource = AppointmentResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    // VS-003: pomjeranje (vrijeme/resursi) ide kroz transakcioni servis — direktan
    // upis bi zaobišao rezervacije i exclusion constraint. Opisna polja se snimaju
    // tek nakon uspješne provjere resursa; status se mijenja akcijama na modelu.
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            $appointment = app(SchedulingService::class)->rescheduleAppointment($record, [
                'starts_at' => $data['starts_at'] ?? null,
                'ends_at' => $data['ends_at'] ?? null,
                'practitioner_id' => $data['practitioner_id'] ?? null,
                'anesthesiologist_id' => $data['anesthesiologist_id'] ?? null,
                'room_id' => $data['room_id'] ?? null,
            ]);
        } catch (BookingConflictException|MissingRequiredResourceException|RuntimeException $e) {
            throw ValidationException::withMessages([
                'starts_at' => $e->getMessage(),
            ]);
        }

        $descriptive = collect($data)->only([
            'animal_id', 'owner_id', 'service_id', 'reason', 'triage',
        ])->filter(fn ($value) => $value !== null)->all();

        if ($descriptive !== []) {
            $appointment->update($descriptive);
        }

        return $appointment;
    }
}
