<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DirectoryListing extends BaseModel
{
    protected $table = 'directory_listings';

    protected $fillable = [
        'organization_id',
        'slug',
        'status',
        'display_name',
        'description',
        'services_offered',
        'species_treated',
        'specialties',
        'languages_spoken',
        'facilities',
        'emergency_info',
        'payment_methods',
        'insurance_accepted',
        'website',
        'social_links',
        'photos',
        'videos',
        'rating_average',
        'rating_count',
        'view_count',
        'inquiry_count',
        'published_at',
        'featured_until',
        'seo',
    ];

    protected $casts = [
        'display_name' => 'array',
        'description' => 'array',
        'services_offered' => 'array',
        'species_treated' => 'array',
        'specialties' => 'array',
        'languages_spoken' => 'array',
        'facilities' => 'array',
        'emergency_info' => 'array',
        'payment_methods' => 'array',
        'insurance_accepted' => 'array',
        'social_links' => 'array',
        'photos' => 'array',
        'videos' => 'array',
        'seo' => 'array',
        'published_at' => 'datetime',
        'featured_until' => 'datetime',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function locales(): HasMany
    {
        return $this->hasMany(DirectoryListingLocale::class);
    }

    public function marketplaceItems(): HasMany
    {
        return $this->hasMany(MarketplaceItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function incrementViewCount(): void
    {
        $this->increment('view_count');
    }

    public function incrementInquiryCount(): void
    {
        $this->increment('inquiry_count');
    }

    public function recalculateRating(): void
    {
        $stats = $this->reviews()
            ->where('status', 'published')
            ->selectRaw('avg(rating) as avg, count(*) as cnt')
            ->first();

        $this->update([
            'rating_average' => round($stats->avg ?? 0, 2),
            'rating_count' => $stats->cnt ?? 0,
        ]);
    }
}
