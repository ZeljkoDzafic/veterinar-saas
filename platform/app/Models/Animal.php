<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Animal extends BaseModel
{
    use SoftDeletes;

    protected $table = 'animals';

    protected $fillable = [
        'organization_id',
        'owner_id',
        'species_id',
        'breed_id',
        'name',
        'microchip',
        'passport_number',
        'sex',
        'date_of_birth',
        'date_of_death',
        'status',
        'weight_kg',
        'weight_date',
        'color',
        'markings',
        'photos',
        'vital_ranges_override',
        'is_sterilized',
        'sterilized_at',
        'medical_alerts',
        'notes',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'date_of_death' => 'date',
        'weight_kg' => 'decimal:2',
        'weight_date' => 'date',
        'markings' => 'array',
        'photos' => 'array',
        'vital_ranges_override' => 'array',
        'sterilized_at' => 'date',
        'medical_alerts' => 'array',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function allergies(): HasMany
    {
        return $this->hasMany(AnimalAllergy::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function ownerProfile(): HasOne
    {
        return $this->hasOne(AnimalOwnerProfile::class);
    }

    public function weights(): HasMany
    {
        return $this->hasMany(AnimalWeight::class);
    }

    public function owners(): BelongsToMany
    {
        return $this->belongsToMany(Owner::class, 'owner_animal')
            ->withPivot('is_primary', 'permissions', 'linked_at')
            ->withTimestamps();
    }

    public function primaryOwner(): BelongsTo
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function species(): BelongsTo
    {
        return $this->belongsTo(Species::class);
    }

    public function breed(): BelongsTo
    {
        return $this->belongsTo(Breed::class);
    }

    public function identities(): HasMany
    {
        return $this->hasMany(AnimalIdentity::class);
    }

    public function encounters(): HasMany
    {
        return $this->hasMany(Encounter::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function clinicalRecords(): HasMany
    {
        return $this->hasMany(ClinicalRecord::class);
    }

    public function medications(): HasMany
    {
        return $this->hasMany(Medication::class);
    }

    public function vitalSigns(): HasMany
    {
        return $this->hasMany(VitalSign::class);
    }

    public function labResults(): HasMany
    {
        return $this->hasMany(LabResult::class);
    }

    public function vaccinations(): HasMany
    {
        return $this->hasMany(Vaccination::class);
    }

    public function deworming(): HasMany
    {
        return $this->hasMany(Deworming::class);
    }

    public function vaccinationReminders(): HasMany
    {
        return $this->hasMany(VaccinationReminder::class);
    }

    public function getAge(): ?string
    {
        if (! $this->date_of_birth) {
            return null;
        }

        $endDate = $this->date_of_death ?? now();
        $diff = $this->date_of_birth->diff($endDate);

        if ($diff->y > 0) {
            return "{$diff->y}y {$diff->m}m";
        }

        if ($diff->m > 0) {
            return "{$diff->m}m {$diff->d}d";
        }

        return "{$diff->d}d";
    }

    public function getAgeInWeeks(): ?int
    {
        if (! $this->date_of_birth) {
            return null;
        }

        $endDate = $this->date_of_death ?? now();

        return (int) $this->date_of_birth->diffInWeeks($endDate);
    }

    public function getVitalRanges(): array
    {
        $base = $this->species?->vital_ranges ?? [];
        $override = $this->vital_ranges_override ?? [];
        $breedOverride = $this->breed?->vital_ranges_override ?? [];

        return array_merge($base, $breedOverride, $override);
    }

    public function isVitalSignNormal(string $sign, float $value): bool
    {
        $ranges = $this->getVitalRanges();
        $key = "{$sign}_min";
        $min = $ranges[$key] ?? null;
        $max = $ranges["{$sign}_max"] ?? null;

        if ($min !== null && $value < $min) {
            return false;
        }
        if ($max !== null && $value > $max) {
            return false;
        }

        return true;
    }

    public function getActiveVaccinations(): Collection
    {
        return $this->vaccinations()
            ->with('vaccine')
            ->where('next_due_at', '>', now())
            ->orWhereNull('next_due_at')
            ->orderBy('administered_at', 'desc')
            ->get();
    }

    public function getDueVaccinations(): Collection
    {
        return $this->vaccinations()
            ->with('vaccine')
            ->where('next_due_at', '<=', now()->addDays(30))
            ->where('next_due_at', '>', now())
            ->get();
    }

    public function getOverdueVaccinations(): Collection
    {
        return $this->vaccinations()
            ->with('vaccine')
            ->where('next_due_at', '<=', now())
            ->get();
    }
}
