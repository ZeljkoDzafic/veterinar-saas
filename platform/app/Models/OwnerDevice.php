<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OwnerDevice extends BaseModel
{
    protected $table = 'owner_devices';

    protected $fillable = ['organization_id', 'owner_id', 'platform', 'token', 'token_hash', 'last_seen_at'];

    protected $hidden = ['token', 'token_hash'];

    protected $casts = ['last_seen_at' => 'datetime', 'token' => 'encrypted'];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }
}
