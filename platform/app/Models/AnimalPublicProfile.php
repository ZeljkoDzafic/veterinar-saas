<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Javni QR profil ljubimca (opt-in vlasnika). Token je sifrovan u bazi (cast) i trazi se preko
 * `token_hash`; opoziv = `is_enabled=false` ili rotacija tokena.
 */
class AnimalPublicProfile extends BaseModel
{
    protected $table = 'animal_public_profiles';

    protected $fillable = [
        'organization_id', 'owner_id', 'animal_id', 'token_hash', 'token', 'is_enabled',
        'show_name', 'show_microchip', 'rotated_at', 'disabled_at',
    ];

    protected $hidden = ['token', 'token_hash'];

    protected $casts = [
        'token' => 'encrypted',
        'is_enabled' => 'boolean',
        'show_name' => 'boolean',
        'show_microchip' => 'boolean',
        'rotated_at' => 'datetime',
        'disabled_at' => 'datetime',
    ];

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }
}
