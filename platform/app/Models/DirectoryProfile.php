<?php

namespace App\Models;

use App\Support\Geo\Models\GeoCity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Javni profil veterinarske ustanove u BiH. Globalna tabela (bez organization_id): "nepreuzet"
 * (active) profil je minimalan i označen kao neverifikovan od ustanove; nakon odobrenog zahtjeva
 * postaje "claimed" i vezuje se za organizaciju. Čitanje javnosti reguliše RLS (samo active/claimed).
 */
class DirectoryProfile extends Model
{
    public const KINDS = ['ambulance', 'station', 'pharmacy', 'clinic'];

    public const STATUSES = ['active', 'claimed', 'hidden', 'removed'];

    protected $table = 'directory_profiles';

    protected $fillable = [
        'slug', 'name', 'kind', 'country_code', 'entity', 'canton', 'city', 'city_id', 'city_slug', 'address', 'phone',
        'email', 'website', 'working_hours', 'serves_pets', 'serves_livestock', 'has_emergency',
        'open_weekends', 'field_visits', 'status', 'claimed_organization_id', 'claimed_at',
    ];

    protected $casts = [
        'serves_pets' => 'boolean',
        'serves_livestock' => 'boolean',
        'has_emergency' => 'boolean',
        'open_weekends' => 'boolean',
        'field_visits' => 'boolean',
        'claimed_at' => 'datetime',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'claimed_organization_id');
    }

    protected static function booted(): void
    {
        // A city picked from the geo list makes the profile consistent: canonical name, slug, entity and canton.
        // Free text profiles (no city_id) are untouched apart from a missing slug.
        static::saving(function (self $profile): void {
            $city = $profile->city_id !== null && $profile->isDirty('city_id') ? GeoCity::query()->with('region.parent.parent')->find($profile->city_id) : null;
            if ($city instanceof GeoCity) {
                $profile->city = $city->name;
                $profile->country_code = $city->effectiveCountry();
                $profile->city_slug = Str::slug($city->name);
                if ($city->country_code === 'BA') {
                    $profile->entity = ['srp' => 'RS', 'fbih' => 'FBiH', 'brcko' => 'BD'][$city->area_code] ?? $profile->entity;
                    $profile->canton = $city->region?->ancestorOfType('canton')?->name;
                }
            }
            if (! $profile->city_slug && $profile->city !== '') {
                $profile->city_slug = Str::slug($profile->city);
            }
        });
    }

    public function claimRequests(): HasMany
    {
        return $this->hasMany(DirectoryClaimRequest::class);
    }

    public function correctionRequests(): HasMany
    {
        return $this->hasMany(DirectoryCorrectionRequest::class);
    }

    public function scopePublic(Builder $query): void
    {
        $query->whereIn('status', ['active', 'claimed']);
    }

    public function isClaimed(): bool
    {
        return $this->status === 'claimed';
    }

    public function isClaimable(): bool
    {
        return $this->status === 'active';
    }

    /** Profil je potpun kad ima adresu i barem jedan javni kontakt (telefon ili e-pošta). */
    public function isComplete(): bool
    {
        return filled($this->address) && (filled($this->phone) || filled($this->email));
    }

    public function websiteUrl(): ?string
    {
        if (blank($this->website)) {
            return null;
        }

        return preg_match('#^https?://#i', $this->website) ? $this->website : 'https://'.$this->website;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
