<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Consent extends BaseModel
{
    protected $table = 'consents';

    protected $fillable = [
        'organization_id',
        'owner_id',
        'animal_id',
        'purpose',
        'status',
        'scope',
        'granted_to',
        'granted_at',
        'expires_at',
        'revoked_at',
        'revocation_reason',
        'granted_by',
        'consent_form_version',
        'signature_hash',
        'metadata',
    ];

    protected $casts = [
        'scope' => 'array',
        'granted_to' => 'array',
        'granted_at' => 'datetime',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function granter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    public function isActive(): bool
    {
        return $this->status === 'active'
            && (! $this->expires_at || $this->expires_at->isFuture());
    }

    public function revoke(User $user, string $reason): void
    {
        $this->update([
            'status' => 'revoked',
            'revoked_at' => now(),
            'revocation_reason' => $reason,
        ]);

        ConsentAuditLog::create([
            'consent_id' => $this->id,
            'action' => 'revoked',
            'old_values' => ['status' => 'active'],
            'new_values' => ['status' => 'revoked', 'reason' => $reason],
            'changed_by' => $user->id,
        ]);
    }

    public function grantTo(array $recipients): void
    {
        $this->update([
            'granted_to' => array_merge($this->granted_to ?? [], $recipients),
        ]);
    }
}
