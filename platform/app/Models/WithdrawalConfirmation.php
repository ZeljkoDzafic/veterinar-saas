<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WithdrawalConfirmation extends BaseModel
{
    protected $table = 'withdrawal_confirmations';

    protected $fillable = [
        'organization_id',
        'farm_id',
        'farm_herd_id',
        'animal_id',
        'product_key',
        'product_name',
        'rule_version',
        'rule_version_verified',
        'administered_at',
        'meat_until',
        'milk_until',
        'eggs_until',
        'confirmed_by',
        'confirmed_at',
        'notes',
    ];

    protected $casts = [
        'rule_version_verified' => 'boolean',
        'administered_at' => 'datetime',
        'meat_until' => 'datetime',
        'milk_until' => 'datetime',
        'eggs_until' => 'datetime',
        'confirmed_at' => 'datetime',
    ];

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function herd(): BelongsTo
    {
        return $this->belongsTo(FarmHerd::class, 'farm_herd_id');
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function isMeatSafeAt(\DateTimeInterface $at): bool
    {
        return $at >= $this->meat_until;
    }

    public function isMilkSafeAt(\DateTimeInterface $at): bool
    {
        return $this->milk_until === null || $at >= $this->milk_until;
    }
}
