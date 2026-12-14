<?php

namespace App\Models;

use App\Domain\Groups\OrganizationGroupService;
use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'organizations';

    public const TYPE_STANDALONE = 'standalone';

    public const TYPE_HEADQUARTERS = 'headquarters';

    public const TYPE_PHARMACY = 'pharmacy';

    public const TYPE_CLINIC = 'clinic';

    public const TYPE_UNITS = [self::TYPE_PHARMACY, self::TYPE_CLINIC];

    protected $fillable = [
        'parent_id',
        'organization_type',
        'name',
        'slug',
        'description',
        'address',
        'city',
        'city_id',
        'country_code',
        'postal_code',
        'latitude',
        'longitude',
        'phone',
        'email',
        'website',
        'license_number',
        'vat_number',
        'fiscalization_jurisdiction',
        'status',
        'settings',
        'branding',
        'trial_ends_at',
        'subscription_ends_at',
        'plan_code',
        'plan_assigned_at',
    ];

    protected $casts = [
        'settings' => 'array',
        'branding' => 'array',
        'trial_ends_at' => 'datetime',
        'subscription_ends_at' => 'datetime',
        'plan_assigned_at' => 'datetime',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    protected static function booted(): void
    {
        static::creating(function ($model) {
            if (empty($model->slug)) {
                $model->slug = Str::slug($model->name);
            }
        });

        // Grupacija (centrala/apoteka/ambulanta) se mijenja samo kroz OrganizationGroupService, koji drzi
        // limite pod zakljucanim redom centrale. Direktan save() koji dira tip ili roditelja pada.
        static::saving(fn (self $model) => app(OrganizationGroupService::class)->guardDirectWrite($model));
        static::deleting(fn (self $model) => app(OrganizationGroupService::class)->guardDelete($model));
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function isHeadquarters(): bool
    {
        return $this->organization_type === self::TYPE_HEADQUARTERS;
    }

    public function isGroupUnit(): bool
    {
        return in_array($this->organization_type, self::TYPE_UNITS, true);
    }

    public function warehouses(): HasMany
    {
        return $this->hasMany(Warehouse::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_organizations')
            ->withPivot('roles', 'permissions', 'is_default', 'joined_at', 'left_at');
    }

    public function practitioners(): HasMany
    {
        return $this->hasMany(Practitioner::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function owners(): HasMany
    {
        return $this->hasMany(Owner::class);
    }

    public function animals(): HasMany
    {
        return $this->hasMany(Animal::class);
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

    public function inventoryItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function directoryListing(): HasOne
    {
        return $this->hasOne(DirectoryListing::class);
    }

    public function getActiveMembership(): ?Membership
    {
        $membership = $this->memberships()
            ->where('status', 'active')
            ->latest()
            ->first();

        return $membership instanceof Membership ? $membership : null;
    }

    public function isTrialActive(): bool
    {
        return $this->trial_ends_at !== null && $this->trial_ends_at->isFuture();
    }

    public function isSubscriptionActive(): bool
    {
        return $this->subscription_ends_at !== null && $this->subscription_ends_at->isFuture();
    }

    public function getEffectiveStatus(): string
    {
        if ($this->status !== 'active') {
            return $this->status;
        }

        if ($this->isSubscriptionActive() || $this->isTrialActive()) {
            return 'active';
        }

        return 'expired';
    }
}
