<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VaccinationCertificate extends BaseModel
{
    protected $table = 'vaccination_certificates';

    protected $fillable = [
        'organization_id',
        'animal_id',
        'owner_id',
        'certificate_number',
        'certificate_type',
        'vaccinations_included',
        'data',
        'qr_code_hash',
        'pdf_path',
        'issued_at',
        'expires_at',
        'status',
        'issued_by',
        'revocation_reason',
    ];

    protected $casts = [
        'vaccinations_included' => 'array',
        'data' => 'array',
        'issued_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function isValid(): bool
    {
        return $this->status === 'valid'
            && (! $this->expires_at || $this->expires_at->isFuture());
    }

    public function revoke(User $user, string $reason): void
    {
        $this->update([
            'status' => 'revoked',
            'revocation_reason' => $reason,
        ]);

        // Log to consent audit
        ConsentAuditLog::create([
            'consent_id' => null, // not a consent but similar audit
            'action' => 'certificate_revoked',
            'old_values' => ['status' => 'valid'],
            'new_values' => ['status' => 'revoked', 'reason' => $reason],
            'changed_by' => $user->id,
        ]);
    }

    public function generateQrData(): array
    {
        return [
            'certificate_number' => $this->certificate_number,
            'animal' => [
                'name' => $this->animal->name,
                'species' => $this->animal->species?->code,
                'microchip' => $this->animal->microchip,
            ],
            'owner' => [
                'name' => $this->owner->getFullName(),
            ],
            'vaccinations' => $this->vaccinations_included,
            'issued_at' => $this->issued_at->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'verify_url' => config('vaccination.certificate.qr_domain').'/verify/'.$this->certificate_number,
        ];
    }
}
