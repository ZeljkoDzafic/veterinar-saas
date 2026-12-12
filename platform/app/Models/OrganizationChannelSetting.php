<?php

namespace App\Models;

/** A practice-level switch for a channel the platform has enabled. Holds no secrets. */
class OrganizationChannelSetting extends BaseModel
{
    protected $table = 'organization_channel_settings';

    protected $fillable = ['organization_id', 'channel', 'enabled', 'updated_by_user_id'];

    protected $casts = ['enabled' => 'boolean'];
}
