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

    public function withdrawalConfirmations(): HasMany
    {
        return $this->hasMany(WithdrawalConfirmation::class);
    }
}
