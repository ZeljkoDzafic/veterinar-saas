<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Farm extends BaseModel
{
    use SoftDeletes;

    protected $table = 'farms';

    protected $fillable = [
        'organization_id',
        'owner_id',
        'name',
        'address',
        'city',
        'city_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function herds(): HasMany
    {
        return $this->hasMany(FarmHerd::class);
    }

    public function herdAnimals(): HasMany
    {
        return $this->hasMany(HerdAnimal::class);
    }

    public function healthEvents(): HasMany
    {
        return $this->hasMany(HerdHealthEvent::class);
    }

    public function reproductiveEvents(): HasMany
    {
        return $this->hasMany(ReproductiveEvent::class);
    }

    public function withdrawalConfirmations(): HasMany
    {
        return $this->hasMany(WithdrawalConfirmation::class);
    }
}
