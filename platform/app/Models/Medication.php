<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Medication extends BaseModel
{
    use SoftDeletes;

    protected $table = 'medications';

    protected $fillable = [
        'organization_id',
        'animal_id',
        'encounter_id',
        'clinical_record_id',
        'prescriber_id',
        'name',
        'active_ingredient',
        'concentration',
        'route',
        'dose_amount',
        'dose_unit',
        'frequency',
        'duration',
        'instructions',
        'status',
        'started_at',
        'ended_at',
        'is_cri',
        'cri_details',
        'batch_number',
        'expiry_date',
        'is_controlled',
        'controlled_schedule',
        'administrations',
        'notes',
    ];

    protected $casts = [
        'started_at' => 'date',
        'ended_at' => 'date',
        'is_cri' => 'boolean',
        'cri_details' => 'array',
        'is_controlled' => 'boolean',
        'administrations' => 'array',
    ];

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function clinicalRecord(): BelongsTo
    {
        return $this->belongsTo(ClinicalRecord::class);
    }

    public function prescriber(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prescriber_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(InventoryBatch::class, 'batch_number', 'batch_number')
            ->where('organization_id', $this->organization_id);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isControlled(): bool
    {
        return $this->is_controlled;
    }

    public function recordAdministration(array $data, User $user): void
    {
        $administrations = $this->administrations ?? [];
        $administrations[] = array_merge($data, [
            'administered_by' => $user->id,
            'administered_at' => now()->toIso8601String(),
        ]);

        $this->update(['administrations' => $administrations]);

        // Update inventory if batch tracked
        if ($this->batch_number) {
            $batch = InventoryBatch::where('batch_number', $this->batch_number)
                ->where('organization_id', $this->organization_id)
                ->first();

            if ($batch) {
                $quantity = $data['quantity'] ?? ($this->dose_amount ?? 0);
                $batch->decrement('quantity_remaining', $quantity);

                InventoryMovement::create([
                    'organization_id' => $this->organization_id,
                    'inventory_item_id' => $batch->inventory_item_id,
                    'batch_id' => $batch->id,
                    'type' => 'administration',
                    'quantity' => -$quantity,
                    'unit' => $this->dose_unit,
                    'related_animal_id' => $this->animal_id,
                    'related_encounter_id' => $this->encounter_id,
                    'related_medication_id' => $this->id,
                    'performed_by' => $user->id,
                    'occurred_at' => now(),
                ]);
            }
        }
    }

    public function complete(): void
    {
        $this->update(['status' => 'completed', 'ended_at' => now()]);
    }

    public function stop(User $user, string $reason): void
    {
        $this->update([
            'status' => 'stopped',
            'ended_at' => now(),
            'notes' => ($this->notes !== null && $this->notes !== '' ? $this->notes."\n" : '')."Stopped by {$user->getFullName()}: $reason",
        ]);
    }

    public function calculateTotalDose(): float
    {
        if (! $this->dose_amount || ! $this->frequency) {
            return 0;
        }

        $dosesPerDay = match (strtoupper($this->frequency)) {
            'SID', 'QD' => 1,
            'BID' => 2,
            'TID' => 3,
            'QID' => 4,
            default => 1,
        };

        $days = (int) abs($this->started_at->diffInDays($this->ended_at ?? now())) + 1;

        return $this->dose_amount * $dosesPerDay * $days;
    }
}
