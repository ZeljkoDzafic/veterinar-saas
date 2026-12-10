<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Owner extends BaseModel
{
    use SoftDeletes;

    protected $table = 'owners';

    protected $fillable = [
        'organization_id',
        'user_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'address',
        'city',
        'country_code',
        'postal_code',
        'tax_id',
        'preferences',
        'preferred_language',
        'marketing_opt_in',
        'is_active',
        'notes',
        'anonymized_at',
    ];

    protected $casts = [
        'preferences' => 'array',
        'anonymized_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function animals(): HasMany
    {
        return $this->hasMany(Animal::class);
    }

    public function animalLinks(): BelongsToMany
    {
        return $this->belongsToMany(Animal::class, 'owner_animal')
            ->withPivot('is_primary', 'permissions', 'linked_at')
            ->withTimestamps();
    }

    public function encounters(): HasMany
    {
        return $this->hasMany(Encounter::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function vaccinations(): HasMany
    {
        return $this->hasMany(Vaccination::class);
    }

    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class);
    }

    public function dataSharingRequests(): HasMany
    {
        return $this->hasMany(DataSharingRequest::class);
    }

    public function getFullName(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function getPreferredContactMethod(): string
    {
        return $this->preferences['contact_method'] ?? 'push';
    }
}
