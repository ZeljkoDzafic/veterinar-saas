<?php

namespace App\Models;

class OwnerDeviceToken extends BaseModel
{
    protected $table = 'owner_device_tokens';

    protected $fillable = ['organization_id', 'owner_id', 'token_hash', 'token_enc', 'platform', 'last_seen_at', 'revoked_at'];

    protected $hidden = ['token_hash', 'token_enc'];

    protected $casts = ['last_seen_at' => 'datetime', 'revoked_at' => 'datetime'];
}
