<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Encounter extends BaseModel
{
    use SoftDeletes;

    protected $table = 'encounters';

    protected $fillable = [
        'organization_id',
        'animal_id',
        'owner_id',
        'practitioner_id',
        'room_id',
        'appointment_id',
        'type',
        'status',
        'started_at',
        'ended_at',
        'chief_complaint',
        'history',
        'vital_signs',
        'triage',
        'metadata',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'vital_signs' => 'array',
        'triage' => 'array',
        'metadata' => 'array',
    ];

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function practitioner(): BelongsTo
    {
        return $this->belongsTo(Practitioner::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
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

    public function anesthesiaRecord(): HasOne
    {
        return $this->hasOne(AnesthesiaRecord::class);
    }

    public function surgeryRecord(): HasOne
    {
        return $this->hasOne(SurgeryRecord::class);
    }

    public function hospitalizationRecord(): HasOne
    {
        return $this->hasOne(HospitalizationRecord::class);
    }

    public function getDurationMinutes(): ?int
    {
        if (! $this->started_at || ! $this->ended_at) {
            return null;
        }

        return (int) abs($this->started_at->diffInMinutes($this->ended_at));
    }

    public function isInProgress(): bool
    {
        return $this->status === 'in_progress';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function canBeEdited(): bool
    {
        return in_array($this->status, ['planned', 'in_progress']);
    }
}
