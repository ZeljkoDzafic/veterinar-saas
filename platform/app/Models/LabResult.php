<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabResult extends BaseModel
{
    protected $table = 'lab_results';

    protected $fillable = [
        'organization_id',
        'encounter_id',
        'animal_id',
        'requested_by',
        'test_name',
        'test_code',
        'category',
        'results',
        'lab_name',
        'lab_accession_number',
        'status',
        'collected_at',
        'reported_at',
        'interpretation',
        'attachments',
    ];

    protected $casts = [
        'results' => 'array',
        'attachments' => 'array',
        'collected_at' => 'datetime',
        'reported_at' => 'datetime',
    ];

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function getAbnormalResults(): array
    {
        $abnormal = [];

        foreach ($this->results as $result) {
            $flag = $result['flag'] ?? null;
            if (in_array($flag, ['H', 'L', 'HH', 'LL', 'A', 'P'])) {
                $abnormal[] = $result;
            }
        }

        return $abnormal;
    }

    public function hasAbnormalResults(): bool
    {
        return ! empty($this->getAbnormalResults());
    }
}
