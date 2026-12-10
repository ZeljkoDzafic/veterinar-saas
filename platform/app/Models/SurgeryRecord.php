<?php

namespace App\Models;

use App\Models\Concerns\SignedParentClinicalRecordGuard;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SurgeryRecord extends BaseModel
{
    use SignedParentClinicalRecordGuard;

    protected static function booted(): void
    {
        parent::booted();

        static::bootSignedParentClinicalRecordGuard();
    }

    protected $table = 'surgery_records';

    protected $fillable = [
        'clinical_record_id',
        'organization_id',
        'animal_id',
        'surgeon_id',
        'assistant_id',
        'anesthetist_id',
        'procedure_name',
        'procedure_code',
        'wound_class',
        'indication',
        'description',
        'findings',
        'complications',
        'specimens',
        'implants',
        'drugs_administered',
        'started_at',
        'ended_at',
        'duration_minutes',
    ];

    protected $casts = [
        'specimens' => 'array',
        'implants' => 'array',
        'drugs_administered' => 'array',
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

    public function surgeon(): BelongsTo
    {
        return $this->belongsTo(User::class, 'surgeon_id');
    }

    public function assistant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assistant_id');
    }

    public function anesthetist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'anesthetist_id');
    }
}
