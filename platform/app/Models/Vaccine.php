<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vaccine extends Model
{
    protected $table = 'vaccines';

    protected $fillable = [
        'code',
        'name',
        'name_localized',
        'manufacturer',
        'atc_vet_code',
        'target_species',
        'target_diseases',
        'route',
        'dose_volume',
        'schedule',
        'is_core',
        'requires_cold_chain',
        'shelf_life_months',
        'is_active',
    ];

    protected $casts = [
        'name_localized' => 'array',
        'target_species' => 'array',
        'target_diseases' => 'array',
        'schedule' => 'array',
    ];

    public function vaccinations(): HasMany
    {
        return $this->hasMany(Vaccination::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(InventoryBatch::class, 'inventory_item_id', 'id')
            ->whereHas('inventoryItem', fn ($q) => $q->where('type', 'vaccine'));
    }

    public function getLocalizedName(string $locale = 'bs'): string
    {
        return $this->name_localized[$locale] ?? $this->name;
    }

    public function getProtocolForSpecies(string $speciesCode): ?array
    {
        if (! $this->schedule) {
            return null;
        }

        foreach (['core', 'non_core', 'risk_based'] as $category) {
            if (isset($this->schedule[$category])) {
                foreach ($this->schedule[$category] as $protocol) {
                    if (in_array($speciesCode, $protocol['target_species'] ?? [$protocol['species'] ?? ''])) {
                        return $protocol;
                    }
                }
            }
        }

        return null;
    }

    public static function getCoreVaccinesForSpecies(string $speciesCode): Collection
    {
        return self::where('is_active', true)
            ->where('is_core', true)
            ->whereJsonContains('target_species', $speciesCode)
            ->get();
    }
}
