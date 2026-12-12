<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An owner's linked chat (Telegram / Viber / WhatsApp) for ONE practice row. The chat id is encrypted
 * at rest; `external_hash` is a keyed hash used only to find the link from a webhook (STOP).
 */
class OwnerChannelLink extends BaseModel
{
    protected $table = 'owner_channel_links';

    protected $fillable = ['organization_id', 'owner_id', 'channel', 'external_id', 'external_hash', 'status', 'stopped_reason', 'linked_at', 'stopped_at'];

    protected $hidden = ['external_id', 'external_hash'];

    protected $casts = [
        'external_id' => 'encrypted',
        'linked_at' => 'datetime',
        'stopped_at' => 'datetime',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public static function hashExternal(string $channel, string $externalId): string
    {
        return hash_hmac('sha256', $channel.':'.$externalId, (string) config('app.key'));
    }
}
