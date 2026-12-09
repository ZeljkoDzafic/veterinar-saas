<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DirectoryListingLocale extends BaseModel
{
    protected $table = 'directory_listing_locales';

    protected $fillable = [
        'directory_listing_id',
        'locale',
        'name',
        'description',
        'services_offered',
        'specialties',
    ];

    protected $casts = [
        'services_offered' => 'array',
        'specialties' => 'array',
    ];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(DirectoryListing::class);
    }
}
