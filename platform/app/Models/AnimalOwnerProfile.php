<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The owner's own part of a pet profile (TB-14, ADR-0023): display name, owner notes, contact preferences and a
 * private photo. Separate from `animals` on purpose: the owner has no write right on the practice's record.
 */
class AnimalOwnerProfile extends BaseModel
{
    protected $table = 'animal_owner_profiles';

    protected $fillable = [
        'organization_id', 'owner_id', 'animal_id', 'display_name', 'owner_notes', 'contact_preferences',
        'photo_path', 'photo_updated_at',
    ];

    protected $casts = [
        'contact_preferences' => 'array',
        'photo_updated_at' => 'datetime',
    ];

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }
}
