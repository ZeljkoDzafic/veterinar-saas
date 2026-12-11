<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Omiljena ambulanta (practitioner_id = null) ili veterinar vlasnika. `organization_id` je ambulanta
 * vlasnika (RLS), `target_organization_id` je omiljena javna ambulanta.
 */
class OwnerFavorite extends BaseModel
{
    protected $table = 'owner_favorites';

    protected $fillable = ['organization_id', 'owner_id', 'target_organization_id', 'practitioner_id'];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }
}
