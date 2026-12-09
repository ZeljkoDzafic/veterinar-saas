<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Breed extends Model
{
    protected $table = 'breeds';

    protected $fillable = [
        'species_id',
        'code',
        'name',
        'vital_ranges_override',
        'common_conditions',
        'avg_weight_kg_min',
        'avg_weight_kg_max',
        'lifespan_years_min',
        'lifespan_years_max',
        'is_active',
    ];

    protected $casts = [
        'name' => 'array',
        'vital_ranges_override' => 'array',
        'common_conditions' => 'array',
    ];

    public function species(): BelongsTo
    {
        return $this->belongsTo(Species::class);
    }

    public function animals(): HasMany
    {
        return $this->hasMany(Animal::class);
    }

    public function getLocalizedName(string $locale = 'bs'): string
    {
        return $this->name[$locale] ?? $this->name['bs'] ?? $this->code;
    }
}
