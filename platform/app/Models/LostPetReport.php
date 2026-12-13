<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Prijava izgubljenog ljubimca. Javno se izlaže samo kroz allow-listu (LostPetService::publicView). */
class LostPetReport extends BaseModel
{
    public const STATUSES = ['active', 'found', 'closed'];

    protected $table = 'lost_pet_reports';

    protected $hidden = ['photo_path'];

    protected $fillable = [
        'organization_id', 'owner_id', 'animal_id', 'public_id', 'status', 'last_seen_area',
        'last_seen_at', 'description', 'photo_path', 'photo_updated_at', 'show_animal_name', 'resolved_at',
    ];

    protected $casts = [
        'last_seen_at' => 'datetime',
        'resolved_at' => 'datetime',
        'photo_updated_at' => 'datetime',
        'show_animal_name' => 'boolean',
    ];

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }
}
