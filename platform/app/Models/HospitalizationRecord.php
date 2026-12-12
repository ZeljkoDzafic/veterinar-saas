<?php

namespace App\Models;

use App\Models\Concerns\SignedParentClinicalRecordGuard;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HospitalizationRecord extends BaseModel
{
    use SignedParentClinicalRecordGuard;

    protected static function booted(): void
    {
        parent::booted();

        static::bootSignedParentClinicalRecordGuard();
    }

    protected $table = 'hospitalization_records';

    protected $fillable = [
        'clinical_record_id',
        'organization_id',
        'animal_id',
        'attending_vet_id',
        'cage_id',
        'admission_reason',
        'treatment_plan',
        'monitoring_schedule',
        'daily_notes',
        'fluid_therapy',
        'nutrition',
        'admitted_at',
        'discharged_at',
        'discharge_status',
        'discharge_instructions',
    ];

    protected $casts = [
        'treatment_plan' => 'array',
        'monitoring_schedule' => 'array',
        'daily_notes' => 'array',
        'fluid_therapy' => 'array',
        'nutrition' => 'array',
        'admitted_at' => 'datetime',
        'discharged_at' => 'datetime',
    ];

    public function clinicalRecord(): BelongsTo
    {
        return $this->belongsTo(ClinicalRecord::class);
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function attendingVet(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attending_vet_id');
    }

    public function cage(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'cage_id');
    }

    public function getDurationHours(): ?float
    {
        if (! $this->admitted_at || ! $this->discharged_at) {
            return null;
        }

        return (int) abs($this->admitted_at->diffInHours($this->discharged_at));
    }

    public function getDailyNotes(): array
    {
        return $this->daily_notes ?? [];
    }

    public function addDailyNote(array $note, User $vet): void
    {
        $notes = $this->daily_notes ?? [];
        $notes[] = array_merge($note, [
            'vet_id' => $vet->id,
            'vet_name' => $vet->getFullName(),
            'recorded_at' => now()->toIso8601String(),
        ]);
        $this->update(['daily_notes' => $notes]);
    }

    public function getTotalFluidsMl(): float
    {
        $total = 0;
        foreach ($this->fluid_therapy ?? [] as $fluid) {
            $total += $fluid['volume_ml'] ?? 0;
        }

        return $total;
    }
}
