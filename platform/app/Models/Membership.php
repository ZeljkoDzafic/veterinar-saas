<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Membership extends BaseModel
{
    protected $table = 'memberships';

    protected $fillable = [
        'organization_id',
        'plan',
        'billing_cycle',
        'price',
        'currency',
        'status',
        'trial_ends_at',
        'current_period_ends_at',
        'cancelled_at',
        'payment_provider',
        'payment_provider_subscription_id',
        'features',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'features' => 'array',
        'trial_ends_at' => 'datetime',
        'current_period_ends_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isTrial(): bool
    {
        return $this->status === 'trial';
    }

    public function cancel(): void
    {
        $this->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
        ]);
    }
}
