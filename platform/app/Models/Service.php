<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends BaseModel
{
    use SoftDeletes;

    protected $table = 'services';

    protected $fillable = [
        'organization_id',
        'code',
        'name',
        'description',
        'type',
        'booking_mode',
        'duration_minutes',
        'buffer_before_minutes',
        'buffer_after_minutes',
        'required_resources',
        'required_practitioner_roles',
        'allowed_species',
        'contraindicated_conditions',
        'requires_consent',
        'is_active',
        'is_emergency',
        'is_surgery',
        'is_hospitalization',
        'settings',
        'deposit_mode',
        'deposit_value',
        'deposit_due_hours',
        'deposit_refund_hours',
        'deposit_forfeit_on_no_show',
    ];

    protected $casts = [
        'deposit_value' => 'decimal:2',
        'deposit_forfeit_on_no_show' => 'boolean',
        'required_resources' => 'array',
        'required_practitioner_roles' => 'array',
        'allowed_species' => 'array',
        'contraindicated_conditions' => 'array',
        'settings' => 'array',
    ];

    public function pricing(): HasMany
    {
        return $this->hasMany(ServicePricing::class);
    }

    public function resources(): HasMany
    {
        return $this->hasMany(ServiceResource::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function getCurrentPrice(string $currency = 'BAM'): ?ServicePricing
    {
        $pricing = $this->pricing()
            ->where('currency', $currency)
            ->where('effective_from', '<=', now())
            ->where(function ($q) {
                $q->whereNull('effective_until')
                    ->orWhere('effective_until', '>=', now());
            })
            ->where('is_default', true)
            ->orWhere(function ($q) {
                $q->where('is_default', false)
                    ->latest('effective_from');
            })
            ->first();

        return $pricing instanceof ServicePricing ? $pricing : null;
    }

    public function calculatePrice(array $modifiers = [], string $currency = 'BAM'): float
    {
        $pricing = $this->getCurrentPrice($currency);
        if (! $pricing) {
            return 0;
        }

        $price = $pricing->base_price;

        if (! empty($pricing->price_modifiers) && ! empty($modifiers)) {
            foreach ($pricing->price_modifiers as $modifierKey => $modifierConfig) {
                if (isset($modifiers[$modifierKey])) {
                    $value = $modifiers[$modifierKey];
                    $multiplier = $modifierConfig['multiplier'] ?? 1.0;
                    $price *= $multiplier;
                }
            }
        }

        return round($price, 2);
    }

    public function requiresRoom(string $roomType): bool
    {
        return collect($this->required_resources ?? [])
            ->contains(fn ($r) => $r['resource_type'] === 'room' && $r['role'] === $roomType);
    }

    public function requiresPractitionerRole(string $role): bool
    {
        return in_array($role, $this->required_practitioner_roles ?? []);
    }

    public function isAllowedForSpecies(string $speciesCode): bool
    {
        return empty($this->allowed_species) || in_array($speciesCode, $this->allowed_species);
    }
}
