<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Pojedinacno grlo na gazdinstvu (usna markica), za razliku od `animals` koji su kucni ljubimci. */
class HerdAnimal extends BaseModel
{
    use SoftDeletes;

    protected $table = 'herd_animals';

    protected $fillable = [
        'organization_id', 'farm_id', 'farm_herd_id', 'species_id', 'ear_tag', 'secondary_id',
        'sex', 'birth_date', 'location', 'status', 'notes',
    ];

    protected $casts = ['birth_date' => 'date'];

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function herd(): BelongsTo
    {
        return $this->belongsTo(FarmHerd::class, 'farm_herd_id');
    }

    public function species(): BelongsTo
    {
        return $this->belongsTo(Species::class);
    }

    public function reproductiveEvents(): HasMany
    {
        return $this->hasMany(ReproductiveEvent::class);
    }
}
