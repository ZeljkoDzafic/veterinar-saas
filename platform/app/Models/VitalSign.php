<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VitalSign extends BaseModel
{
    protected $table = 'vital_signs';

    protected $fillable = [
        'organization_id',
        'encounter_id',
        'animal_id',
        'recorded_by',
        'recorded_at',
        'temperature_c',
        'heart_rate',
        'respiratory_rate',
        'blood_pressure',
        'spo2',
        'weight_kg',
        'bcs',
        'pain_score',
        'capillary_refill',
        'mucous_membranes',
        'additional',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
        'temperature_c' => 'decimal:1',
        'weight_kg' => 'decimal:2',
        'capillary_refill' => 'array',
        'mucous_membranes' => 'array',
        'additional' => 'array',
    ];

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function isNormalForAnimal(): bool
    {
        if (! $this->animal) {
            return true;
        }

        $checks = [
            'temperature_c' => $this->temperature_c,
            'heart_rate' => $this->heart_rate,
            'respiratory_rate' => $this->respiratory_rate,
            'spo2' => $this->spo2,
        ];

        foreach ($checks as $sign => $value) {
            if ($value !== null && ! $this->animal->isVitalSignNormal($sign, $value)) {
                return false;
            }
        }

        return true;
    }

    public function getAbnormalSigns(): array
    {
        $abnormal = [];

        if (! $this->animal) {
            return $abnormal;
        }

        $checks = [
            'temperature_c' => $this->temperature_c,
            'heart_rate' => $this->heart_rate,
            'respiratory_rate' => $this->respiratory_rate,
            'spo2' => $this->spo2,
        ];

        foreach ($checks as $sign => $value) {
            if ($value !== null && ! $this->animal->isVitalSignNormal($sign, $value)) {
                $abnormal[] = $sign;
            }
        }

        return $abnormal;
    }
}
