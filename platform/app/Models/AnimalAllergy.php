<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnimalAllergy extends BaseModel
{
    protected $table = 'animal_allergies';

    protected $fillable = ['organization_id', 'animal_id', 'allergen', 'reaction', 'severity', 'noted_at', 'resolved_at', 'recorded_by_user_id'];

    protected $casts = ['noted_at' => 'date', 'resolved_at' => 'datetime'];

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }
}
