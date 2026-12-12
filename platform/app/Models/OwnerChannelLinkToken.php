<?php

namespace App\Models;

class OwnerChannelLinkToken extends BaseModel
{
    public const UPDATED_AT = null;

    protected $table = 'owner_channel_link_tokens';

    protected $fillable = ['organization_id', 'owner_id', 'created_by_user_id', 'channel', 'token_hash', 'expires_at', 'used_at'];

    protected $hidden = ['token_hash'];

    protected $casts = ['expires_at' => 'datetime', 'used_at' => 'datetime'];
}
