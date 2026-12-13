<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vaccination extends BaseModel
{
    use SoftDeletes;

    protected $table = 'vaccinations';

    protected $fillable = [
        'organization_id',
        'animal_id',
        'owner_id',
        'encounter_id',
        'vaccine_id',
        'batch_id',
        'administered_by',
        'route',
        'site',
        'dose_given',
        'dose_unit',
        'administered_at',
        'next_due_at',
        'certificate_number',
        'certificate_data',
        'certificate_qr_hash',
        'is_booster',
        'adverse_reaction',
        'notes',
    ];

    protected $casts = [
        'administered_at' => 'datetime',
        'next_due_at' => 'date',
        'certificate_data' => 'array',
        'is_booster' => 'boolean',
    ];

    protected static function booted(): void
    {
        parent::booted();

        // Vakcinacija sa izdatim certifikatom je evidencija primjene: identitet,
        // vakcina, batch, put/doma i datum se ne mijenjaju (VS-004). Naknadno se
        // smiju dopisati samo neželjena reakcija i napomena.
        static::updating(function (Vaccination $vaccination) {
            if (empty($vaccination->getOriginal('certificate_number'))) {
                return;
            }

            $blocked = array_diff(array_keys($vaccination->getDirty()), ['adverse_reaction', 'notes', 'updated_at']);

            if ($blocked !== []) {
                throw new \RuntimeException('Vakcinacija sa izdatim certifikatom je nepromjenjiva. Dozvoljena je samo dopuna neželjene reakcije i napomene.');
            }
        });
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function vaccine(): BelongsTo
    {
        return $this->belongsTo(Vaccine::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(InventoryBatch::class);
    }

    public function administrator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'administered_by');
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(VaccinationCertificate::class);
    }

    public function isDue(): bool
    {
        return $this->next_due_at !== null && $this->next_due_at->isPast();
    }

    public function isOverdue(): bool
    {
        return $this->next_due_at !== null && $this->next_due_at->lt(now()->subDays(30));
    }

    public function getDaysUntilDue(): ?int
    {
        if (! $this->next_due_at) {
            return null;
        }

        return (int) now()->diffInDays($this->next_due_at, false);
    }

    public function generateCertificateNumber(): string
    {
        $year = now()->year;
        $sequence = self::where('organization_id', $this->organization_id)
            ->whereYear('administered_at', $year)
            ->count() + 1;

        return "VAC-{$year}-{$this->organization_id}-".str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
    }

    public function generateCertificateData(): array
    {
        $animal = $this->animal;
        $owner = $this->owner ?: $animal?->owner;
        $vaccine = $this->vaccine;

        return [
            'certificate_number' => $this->certificate_number,
            'issued_at' => now()->toIso8601String(),
            'animal' => [
                'id' => $animal?->id,
                'name' => $animal?->name,
                'species' => $animal?->species?->code,
                'breed' => $animal?->breed?->code,
                'microchip' => $animal?->microchip,
            ],
            'owner' => [
                'id' => $owner?->id,
                'name' => $owner?->getFullName(),
                'email' => $owner?->email,
                'phone' => $owner?->phone,
            ],
            'vaccination' => [
                'vaccine' => $vaccine?->name,
                'administered_at' => optional($this->administered_at)->toIso8601String(),
                'next_due_at' => optional($this->next_due_at)->toDateString(),
                'batch' => $this->batch?->batch_number,
                'route' => $this->route,
            ],
        ];
    }

    public function calculateNextDue(): ?Carbon
    {
        if (! $this->vaccine || ! $this->vaccine->schedule) {
            return null;
        }

        $protocol = $this->vaccine->getProtocolForSpecies($this->animal?->species?->code ?? '');
        if (! $protocol) {
            return null;
        }

        // Simple booster logic - in reality would use protocol schedule
        $lastDose = $this->administered_at;
        $intervalWeeks = $protocol['interval_weeks'] ?? 52;

        return $lastDose->addWeeks($intervalWeeks);
    }
}
