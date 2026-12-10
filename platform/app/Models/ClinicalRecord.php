<?php

namespace App\Models;

use App\Domain\Events\OutboxEventRecorder;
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

    protected static function booted(): void
    {
        parent::booted();

        // Ustav §4: potpisan zapis se ne mijenja — ispravka je nova verzija (correct()).
        // Jedina dozvoljena izmjena potpisanog originala je interne tranzicija u 'corrected'
        // koju radi correct() nakon što nova verzija nastane; sadržaj ostaje netaknut.
        static::updating(function (ClinicalRecord $record) {
            if ($record->getOriginal('status') !== 'signed') {
                return;
            }

            $dirty = array_diff(array_keys($record->getDirty()), ['updated_at']);
            $contentChanged = array_diff($dirty, ['status']) !== [];

            if ($contentChanged || ($record->isDirty('status') && $record->status !== 'corrected')) {
                throw new \RuntimeException('Potpisan klinički zapis je nepromjenjiv. Koristite ispravku (novu verziju) umjesto izmjene originala.');
            }
        });

        static::deleting(function (ClinicalRecord $record) {
            if ($record->status === 'signed') {
                throw new \RuntimeException('Potpisan klinički zapis se ne može obrisati.');
            }
        });
    }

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
        $now = now();

        $this->update([
            'status' => 'signed',
            'signed_at' => $now,
            'signed_by' => $user->id,
            'signature_hash' => hash('sha256', $this->getSignaturePayload().$user->id.$now->toIso8601String()),
        ]);

        app(OutboxEventRecorder::class)->record(
            $this->organization_id !== null ? (string) $this->organization_id : null,
            'clinical.signed',
            self::class,
            $this->id,
            ['version' => $this->version, 'signed_by' => $user->id, 'record_type' => $this->record_type]
        );
    }

    public function correct(array $newData, string $reason, User $user): self
    {
        if (! $this->canBeCorrected()) {
            throw new \RuntimeException('Samo potpisan zapis se ispravlja novom verzijom; nacrt se uređuje direktno.');
        }

        // Nova verzija počinje kao nacrt (može se potpisati); original ostaje sačuvan
        // sa nepromijenjenim sadržajem i statusom 'corrected' (zamijenjen novom verzijom).
        $newVersion = $this->replicate();
        $newVersion->fill($newData);
        $newVersion->status = 'draft';
        $newVersion->version = $this->version + 1;
        $newVersion->previous_version_id = $this->id;
        $newVersion->correction_reason = $reason;
        $newVersion->author_id = $user->id;
        $newVersion->signed_at = null;
        $newVersion->signed_by = null;
        $newVersion->signature_hash = null;
        $newVersion->save();

        $this->update(['status' => 'corrected']);

        app(OutboxEventRecorder::class)->record(
            $this->organization_id !== null ? (string) $this->organization_id : null,
            'clinical.amended',
            self::class,
            $this->id,
            ['new_version_id' => $newVersion->id, 'new_version' => $newVersion->version, 'reason' => $reason, 'by' => $user->id]
        );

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
