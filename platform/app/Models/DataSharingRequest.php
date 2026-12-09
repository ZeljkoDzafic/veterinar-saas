<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataSharingRequest extends BaseModel
{
    protected $table = 'data_sharing_requests';

    protected $fillable = [
        'organization_id',
        'target_organization_id',
        'owner_id',
        'animal_id',
        'requested_purposes',
        'requested_scope',
        'status',
        'reason',
        'requested_at',
        'responded_at',
        'responded_by',
        'rejection_reason',
        'expires_at',
        'access_granted_at',
        'access_revoked_at',
        'metadata',
    ];

    protected $casts = [
        'requested_purposes' => 'array',
        'requested_scope' => 'array',
        'requested_at' => 'datetime',
        'responded_at' => 'datetime',
        'expires_at' => 'datetime',
        'access_granted_at' => 'datetime',
        'access_revoked_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function targetOrganization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'target_organization_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by');
    }

    public function approve(User $user): void
    {
        $this->update([
            'status' => 'approved',
            'responded_at' => now(),
            'responded_by' => $user->id,
            'access_granted_at' => now(),
        ]);
    }

    public function reject(User $user, string $reason): void
    {
        $this->update([
            'status' => 'rejected',
            'responded_at' => now(),
            'responded_by' => $user->id,
            'rejection_reason' => $reason,
        ]);
    }

    public function revokeAccess(): void
    {
        $this->update([
            'status' => 'revoked',
            'access_revoked_at' => now(),
        ]);
    }
}
