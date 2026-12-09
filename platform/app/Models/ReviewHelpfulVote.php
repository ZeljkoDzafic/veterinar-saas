<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewHelpfulVote extends BaseModel
{
    protected $table = 'review_helpful_votes';

    protected $fillable = [
        'review_id',
        'owner_id',
        'is_helpful',
    ];

    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }
}
