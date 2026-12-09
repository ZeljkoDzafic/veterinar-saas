<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Review extends BaseModel
{
    protected $table = 'reviews';

    protected $fillable = [
        'organization_id',
        'directory_listing_id',
        'owner_id',
        'animal_id',
        'appointment_id',
        'rating',
        'comment',
        'ratings_breakdown',
        'status',
        'is_verified',
        'is_anonymous',
        'responded_by',
        'response',
        'responded_at',
    ];

    protected $casts = [
        'ratings_breakdown' => 'array',
        'responded_at' => 'datetime',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function directoryListing(): BelongsTo
    {
        return $this->belongsTo(DirectoryListing::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by');
    }

    public function helpfulVotes(): HasMany
    {
        return $this->hasMany(ReviewHelpfulVote::class);
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function respond(User $user, string $response): void
    {
        $this->update([
            'responded_by' => $user->id,
            'response' => $response,
            'responded_at' => now(),
        ]);

        $this->directoryListing->recalculateRating();
    }
}
