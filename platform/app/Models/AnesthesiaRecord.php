<?php

namespace App\Models;

use App\Models\Concerns\SignedParentClinicalRecordGuard;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnesthesiaRecord extends BaseModel
{
    use SignedParentClinicalRecordGuard;

    protected static function booted(): void
    {
        parent::booted();

        static::bootSignedParentClinicalRecordGuard();
    }

    protected $table = 'anesthesia_records';

    protected $fillable = [
        'clinical_record_id',
        'organization_id',
        'animal_id',
        'anesthetist_id',
        'surgeon_id',
        'asa_class',
        'premedication',
        'induction',
        'maintenance',
        'ventilation',
        'monitoring',
        'drugs_administered',
        'fluids_administered',
        'complications',
        'recovery',
        'started_at',
        'ended_at',
    ];

    protected $casts = [
        'ventilation' => 'array',
        'monitoring' => 'array',
        'drugs_administered' => 'array',
        'fluids_administered' => 'array',
        'complications' => 'array',
        'recovery' => 'array',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function clinicalRecord(): BelongsTo
    {
        return $this->belongsTo(ClinicalRecord::class);
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function anesthetist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'anesthetist_id');
    }

    public function surgeon(): BelongsTo
    {
        return $this->belongsTo(User::class, 'surgeon_id');
    }

    public function getDurationMinutes(): ?int
    {
        if (! $this->started_at || ! $this->ended_at) {
            return null;
        }

        return (int) abs($this->started_at->diffInMinutes($this->ended_at));
    }

    public function getTotalDrugs(): array
    {
        return $this->drugs_administered ?? [];
    }

    public function getTotalFluidsMl(): float
    {
        $total = 0;
        foreach ($this->fluids_administered ?? [] as $fluid) {
            $total += $fluid['volume_ml'] ?? 0;
        }

        return $total;
    }
}
