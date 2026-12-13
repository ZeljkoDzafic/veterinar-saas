<?php

namespace App\Services;

use App\Jobs\GenerateCertificatePdf;
use App\Jobs\SendVaccinationReminder;
use App\Models\Animal;
use App\Models\Vaccination;
use App\Models\VaccinationCertificate;
use App\Models\VaccinationReminder;
use App\Models\Vaccine;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class VaccinationService
{
    public function getDueVaccinations(Animal $animal): Collection
    {
        $speciesCode = $animal->species?->code;
        if (! $speciesCode) {
            return collect();
        }

        $coreVaccines = Vaccine::getCoreVaccinesForSpecies($speciesCode);
        $due = collect();

        foreach ($coreVaccines as $vaccine) {
            $lastVaccination = Vaccination::where('animal_id', $animal->id)
                ->where('vaccine_id', $vaccine->id)
                ->where('status', '!=', 'cancelled')
                ->latest('administered_at')
                ->first();

            if (! $lastVaccination) {
                // Never vaccinated - due immediately
                $due->push([
                    'vaccine' => $vaccine,
                    'status' => 'never_vaccinated',
                    'last_administered' => null,
                    'next_due' => now(),
                    'protocol' => $vaccine->getProtocolForSpecies($speciesCode),
                ]);
            } else {
                $nextDue = $lastVaccination->calculateNextDue();
                if ($nextDue !== null && $nextDue->isPast()) {
                    $due->push([
                        'vaccine' => $vaccine,
                        'status' => 'overdue',
                        'last_administered' => $lastVaccination->administered_at,
                        'next_due' => $nextDue,
                        'days_overdue' => (int) abs($nextDue->diffInDays(now())),
                        'protocol' => $vaccine->getProtocolForSpecies($speciesCode),
                    ]);
                } elseif ($nextDue !== null && (int) abs($nextDue->diffInDays(now())) <= 30) {
                    $due->push([
                        'vaccine' => $vaccine,
                        'status' => 'due_soon',
                        'last_administered' => $lastVaccination->administered_at,
                        'next_due' => $nextDue,
                        'days_until_due' => (int) now()->diffInDays($nextDue, false),
                        'protocol' => $vaccine->getProtocolForSpecies($speciesCode),
                    ]);
                }
            }
        }

        return $due;
    }

    public function createVaccinationReminders(Animal $animal): void
    {
        $dueVaccines = $this->getDueVaccinations($animal);

        foreach ($dueVaccines as $due) {
            $vaccine = $due['vaccine'];
            $nextDue = $due['next_due'] ?? now()->addDays(7);

            // Check if reminder already exists
            $existing = VaccinationReminder::where('animal_id', $animal->id)
                ->where('vaccine_id', $vaccine->id)
                ->where('due_date', $nextDue->toDateString())
                ->whereIn('status', ['pending', 'sent'])
                ->first();

            if (! $existing) {
                VaccinationReminder::create([
                    'organization_id' => $animal->organization_id,
                    'animal_id' => $animal->id,
                    'vaccine_id' => $vaccine->id,
                    'due_date' => $nextDue,
                    'status' => 'pending',
                ]);
            }
        }
    }

    public function processReminders(): int
    {
        $reminders = VaccinationReminder::where('status', 'pending')
            ->where('due_date', '<=', now()->addDays(7))
            ->where('due_date', '>=', now()->subDays(30))
            ->with(['animal.owner'])
            ->get();

        $sent = 0;
        foreach ($reminders as $reminder) {
            $channels = [];

            // Check owner preferences
            $owner = $reminder->animal->owner;
            $prefs = $owner->preferences ?? [];

            if (($prefs['push_opt_in'] ?? true)) {
                $channels[] = 'push';
            }
            if (($prefs['email_opt_in'] ?? true) && $owner->email) {
                $channels[] = 'email';
            }
            if (($prefs['sms_opt_in'] ?? false) && $owner->phone) {
                $channels[] = 'sms';
            }
            if (($prefs['whatsapp_opt_in'] ?? false) && $owner->phone) {
                $channels[] = 'whatsapp';
            }

            if (! empty($channels)) {
                SendVaccinationReminder::dispatch($reminder->id, $channels, $reminder->organization_id);
                $reminder->markSent($channels);
                $sent++;
            }
        }

        return $sent;
    }

    public function generateCertificate(Vaccination $vaccination, string $type = 'rabies'): VaccinationCertificate
    {
        return DB::transaction(function () use ($vaccination, $type) {
            $certificate = VaccinationCertificate::create([
                'organization_id' => $vaccination->organization_id,
                'animal_id' => $vaccination->animal_id,
                'owner_id' => $vaccination->owner_id,
                'certificate_number' => $vaccination->generateCertificateNumber(),
                'certificate_type' => $type,
                'vaccinations_included' => [$vaccination->id],
                'data' => $this->buildCertificateData($vaccination, $type),
                'qr_code_hash' => hash('sha256', $vaccination->certificate_number),
                'issued_at' => now(),
                'expires_at' => $type === 'rabies' ? now()->addYears(3) : now()->addYears(1),
                'status' => 'valid',
                'issued_by' => auth()->id(),
            ]);

            $vaccination->update([
                'certificate_number' => $certificate->certificate_number,
                'certificate_data' => $certificate->data,
                'certificate_qr_hash' => $certificate->qr_code_hash,
            ]);

            // Generate PDF
            GenerateCertificatePdf::dispatch($certificate->id, $certificate->organization_id);

            return $certificate;
        });
    }

    public function generateMultiVaccineCertificate(Animal $animal, array $vaccinationIds, string $type = 'eu_pet_passport'): VaccinationCertificate
    {
        return DB::transaction(function () use ($animal, $vaccinationIds, $type) {
            $vaccinations = Vaccination::whereIn('id', $vaccinationIds)
                ->where('animal_id', $animal->id)
                ->get();

            $certificate = VaccinationCertificate::create([
                'organization_id' => $animal->organization_id,
                'animal_id' => $animal->id,
                'owner_id' => $animal->owner_id,
                'certificate_number' => $this->generateMultiCertificateNumber($animal),
                'certificate_type' => $type,
                'vaccinations_included' => $vaccinationIds,
                'data' => $this->buildMultiCertificateData($animal, $vaccinations, $type),
                'qr_code_hash' => hash('sha256', $animal->id.implode(',', $vaccinationIds)),
                'issued_at' => now(),
                'expires_at' => now()->addYears(1),
                'status' => 'valid',
                'issued_by' => auth()->id(),
            ]);

            foreach ($vaccinations as $v) {
                $v->update([
                    'certificate_number' => $certificate->certificate_number,
                    'certificate_data' => $certificate->data,
                    'certificate_qr_hash' => $certificate->qr_code_hash,
                ]);
            }

            GenerateCertificatePdf::dispatch($certificate->id, $certificate->organization_id);

            return $certificate;
        });
    }

    public function verifyCertificate(string $certificateNumber): ?array
    {
        $certificate = VaccinationCertificate::with(['animal', 'owner', 'organization'])
            ->where('certificate_number', $certificateNumber)
            ->where('status', 'valid')
            ->first();

        if (! $certificate) {
            return null;
        }

        if ($certificate->expires_at !== null && $certificate->expires_at->isPast()) {
            return [
                'valid' => false,
                'reason' => 'expired',
                'certificate' => $certificate,
            ];
        }

        return [
            'valid' => true,
            'certificate' => $certificate,
            'verify_url' => config('vaccination.certificate.qr_domain').'/verify/'.$certificateNumber,
        ];
    }

    protected function buildCertificateData(Vaccination $vaccination, string $type): array
    {
        return [
            'type' => $type,
            'certificate_number' => $vaccination->certificate_number,
            'issued_at' => now()->toIso8601String(),
            'animal' => [
                'name' => $vaccination->animal->name,
                'species' => $vaccination->animal->species?->code,
                'breed' => $vaccination->animal->breed?->code,
                'sex' => $vaccination->animal->sex,
                'date_of_birth' => $vaccination->animal->date_of_birth?->toDateString(),
                'microchip' => $vaccination->animal->microchip,
                'passport_number' => $vaccination->animal->passport_number,
            ],
            'owner' => [
                'name' => $vaccination->owner->getFullName(),
                'address' => $vaccination->owner->address,
                'city' => $vaccination->owner->city,
                'country' => $vaccination->owner->country_code,
            ],
            'vaccination' => [
                'vaccine' => $vaccination->vaccine->getLocalizedName(),
                'batch_number' => $vaccination->batch?->batch_number,
                'administered_at' => $vaccination->administered_at->toIso8601String(),
                'route' => $vaccination->route,
                'site' => $vaccination->site,
                'next_due' => $vaccination->next_due_at?->toDateString(),
            ],
            'veterinarian' => [
                'name' => $vaccination->administrator->getFullName(),
                'license_number' => $vaccination->administrator->practitioner?->license_number,
            ],
            'organization' => [
                'name' => $vaccination->organization->name,
                'address' => $vaccination->organization->address,
                'city' => $vaccination->organization->city,
                'license_number' => $vaccination->organization->license_number,
            ],
        ];
    }

    protected function buildMultiCertificateData(Animal $animal, Collection $vaccinations, string $type): array
    {
        return [
            'type' => $type,
            'issued_at' => now()->toIso8601String(),
            'animal' => [
                'name' => $animal->name,
                'species' => $animal->species?->code,
                'breed' => $animal->breed?->code,
                'sex' => $animal->sex,
                'date_of_birth' => $animal->date_of_birth?->toDateString(),
                'microchip' => $animal->microchip,
                'passport_number' => $animal->passport_number,
            ],
            'owner' => [
                'name' => $animal->owner->getFullName(),
                'address' => $animal->owner->address,
                'city' => $animal->owner->city,
                'country' => $animal->owner->country_code,
            ],
            'vaccinations' => $vaccinations->map(fn ($v) => [
                'vaccine' => $v->vaccine->getLocalizedName(),
                'batch_number' => $v->batch?->batch_number,
                'administered_at' => $v->administered_at->toIso8601String(),
                'route' => $v->route,
                'next_due' => $v->next_due_at?->toDateString(),
                'veterinarian' => $v->administrator->getFullName(),
            ]),
            'organization' => [
                'name' => $animal->organization->name,
                'address' => $animal->organization->address,
                'city' => $animal->organization->city,
                'license_number' => $animal->organization->license_number,
            ],
        ];
    }

    protected function generateMultiCertificateNumber(Animal $animal): string
    {
        $year = now()->year;
        $sequence = VaccinationCertificate::where('organization_id', $animal->organization_id)
            ->whereYear('issued_at', $year)
            ->count() + 1;

        return "MVC-{$year}-{$animal->organization_id}-".str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
    }
}
