<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnimalWeight extends BaseModel
{
    protected $table = 'animal_weights';

    protected $fillable = ['organization_id', 'animal_id', 'weight_kg', 'measured_at', 'recorded_by_user_id'];

    protected $casts = ['measured_at' => 'date', 'weight_kg' => 'decimal:2'];

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }
}
