<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmergencyCase extends BaseModel
{
    protected $table = 'emergency_cases';

    protected $fillable = [
        'organization_id',
        'animal_id',
        'owner_id',
        'caller_name',
        'caller_phone',
        'description',
        'triage_result',
        'triage_urgency',
        'recommended_specialty',
        'routed_to_organization_id',
        'routed_to_practitioner_id',
        'accepted_by',
        'received_at',
        'triaged_at',
        'routed_at',
        'accepted_at',
        'arrived_at',
        'status',
        'outcome',
        'metadata',
        'public_token_hash',
    ];

    protected $hidden = ['public_token_hash'];

    protected $casts = [
        'triage_result' => 'array',
        'received_at' => 'datetime',
        'triaged_at' => 'datetime',
        'routed_at' => 'datetime',
        'accepted_at' => 'datetime',
        'arrived_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function routedToOrganization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'routed_to_organization_id');
    }

    public function routedToPractitioner(): BelongsTo
    {
        return $this->belongsTo(Practitioner::class, 'routed_to_practitioner_id');
    }

    public function acceptor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accepted_by');
    }

    public function routingLog(): HasMany
    {
        return $this->hasMany(EmergencyRoutingLog::class);
    }

    public function isEmergency(): bool
    {
        return $this->triage_urgency === 'emergency';
    }

    public function isUrgent(): bool
    {
        return $this->triage_urgency === 'urgent';
    }

    public function accept(User $user): void
    {
        $this->update([
            'status' => 'accepted',
            'accepted_by' => $user->id,
            'accepted_at' => now(),
        ]);
    }

    public function markArrived(): void
    {
        $this->update([
            'status' => 'arrived',
            'arrived_at' => now(),
        ]);
    }

    public function complete(string $outcome): void
    {
        $this->update([
            'status' => 'completed',
            'outcome' => $outcome,
        ]);
    }
}
