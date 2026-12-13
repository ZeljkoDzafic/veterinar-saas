<?php

namespace App\Filament\Practice\Resources\Appointments\Pages;

use App\Domain\Scheduling\Exceptions\BookingConflictException;
use App\Domain\Scheduling\Exceptions\MissingRequiredResourceException;
use App\Filament\Practice\Resources\Appointments\AppointmentResource;
use App\Models\Animal;
use App\Models\Service;
use App\Services\SchedulingService;
use Carbon\Carbon;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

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

    // VS-003: kreiranje ide isključivo kroz transakcioni booking servis —
    // termin se ne potvrđuje bez rezervacije svih obaveznih resursa (ustav §5).
    protected function handleRecordCreation(array $data): Model
    {
        $organizationId = $data['organization_id']
            ?? (app()->bound('tenant') ? app('tenant')->getTenantId() : null)
            ?? session('current_organization_id');

        if (! $organizationId) {
            throw ValidationException::withMessages([
                'starts_at' => 'Nije odabrana ordinacija (tenant kontekst nedostaje).',
            ]);
        }

        $service = Service::findOrFail($data['service_id']);

        try {
            return app(SchedulingService::class)->bookAppointment((string) $organizationId, $service, [
                'animal_id' => $data['animal_id'],
                'owner_id' => $data['owner_id'],
                'practitioner_id' => $data['practitioner_id'] ?? null,
                'anesthesiologist_id' => $data['anesthesiologist_id'] ?? null,
                'room_id' => $data['room_id'] ?? null,
                'booking_mode' => $data['booking_mode'],
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'] ?? null,
                'reason' => $data['reason'] ?? null,
                'triage' => $data['triage'] ?? null,
                'metadata' => $data['metadata'] ?? null,
                'created_by' => $data['created_by'] ?? auth()->id(),
            ]);
        } catch (BookingConflictException|MissingRequiredResourceException $e) {
            throw ValidationException::withMessages([
                'starts_at' => $e->getMessage(),
            ]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
