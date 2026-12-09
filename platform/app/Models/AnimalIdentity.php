<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnimalIdentity extends BaseModel
{
    protected $table = 'animal_identities';

    protected $fillable = [
        'animal_id',
        'identity_type',
        'identity_value',
        'issuing_authority',
        'country_code',
        'issued_at',
        'expires_at',
        'verification_status',
        'verification_data',
    ];

    protected $casts = [
        'issued_at' => 'date',
        'expires_at' => 'date',
        'verification_data' => 'array',
    ];

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_code', 'code');
    }
}
