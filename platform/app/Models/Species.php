<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Species extends Model
{
    protected $table = 'species';

    protected $fillable = [
        'code',
        'category',
        'name',
        'vital_ranges',
        'vaccination_protocols',
        'is_active',
    ];

    protected $casts = [
        'name' => 'array',
        'vital_ranges' => 'array',
        'vaccination_protocols' => 'array',
    ];

    public function breeds(): HasMany
    {
        return $this->hasMany(Breed::class);
    }

    public function animals(): HasMany
    {
        return $this->hasMany(Animal::class);
    }

    public function getLocalizedName(string $locale = 'bs'): string
    {
        return $this->name[$locale] ?? $this->name['bs'] ?? $this->code;
    }

    public static function getByCode(string $code): ?self
    {
        return self::where('code', $code)->where('is_active', true)->first();
    }
}
