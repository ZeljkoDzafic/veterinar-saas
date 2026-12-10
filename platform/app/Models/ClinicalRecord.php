<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ClinicalRecord extends BaseModel
{
    protected $table = 'clinical_records';

    protected $fillable = [
        'organization_id',
        'encounter_id',
        'animal_id',
        'author_id',
        'record_type',
        'status',
        'subjective',
        'objective',
        'assessment',
        'plan',
        'structured_data',
        'attachments',
        'signed_at',
        'signed_by',
        'signature_hash',
        'version',
        'previous_version_id',
        'correction_reason',
    ];

    protected $casts = [
        'structured_data' => 'array',
        'attachments' => 'array',
        'signed_at' => 'datetime',
        'version' => 'integer',
    ];

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function signer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by');
    }

    public function previousVersion(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_version_id');
    }

    public function nextVersions(): HasMany
    {
        return $this->hasMany(self::class, 'previous_version_id');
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

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isSigned(): bool
    {
        return $this->status === 'signed';
    }

    public function canBeSigned(): bool
    {
        return $this->status === 'draft';
    }

    public function canBeCorrected(): bool
    {
        return $this->status === 'signed';
    }

    public function sign(User $user): void
    {
        $this->update([
            'status' => 'signed',
            'signed_at' => now(),
            'signed_by' => $user->id,
            'signature_hash' => hash('sha256', $this->getSignaturePayload().$user->id.now()->toIso8601String()),
        ]);
    }

    public function correct(array $newData, string $reason, User $user): self
    {
        $newVersion = $this->replicate();
        $newVersion->fill($newData);
        $newVersion->status = 'corrected';
        $newVersion->version = $this->version + 1;
        $newVersion->previous_version_id = $this->id;
        $newVersion->correction_reason = $reason;
        $newVersion->author_id = $user->id;
        $newVersion->signed_at = null;
        $newVersion->signed_by = null;
        $newVersion->signature_hash = null;
        $newVersion->save();

        $this->update(['status' => 'corrected']);

        return $newVersion;
    }

    protected function getSignaturePayload(): string
    {
        return json_encode([
            'encounter_id' => $this->encounter_id,
            'animal_id' => $this->animal_id,
            'record_type' => $this->record_type,
            'subjective' => $this->subjective,
            'objective' => $this->objective,
            'assessment' => $this->assessment,
            'plan' => $this->plan,
            'structured_data' => $this->structured_data,
            'version' => $this->version,
        ]);
    }

    public function verifySignature(): bool
    {
        if (! $this->signature_hash || ! $this->signed_by) {
            return false;
        }

        $user = User::find($this->signed_by);
        if (! $user) {
            return false;
        }

        $expected = hash('sha256', $this->getSignaturePayload().$user->id.$this->signed_at->toIso8601String());

        return hash_equals($expected, $this->signature_hash);
    }
}
