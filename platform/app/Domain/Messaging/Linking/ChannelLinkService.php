<?php

namespace App\Domain\Messaging\Linking;

use App\Domain\Messaging\ChannelConsent;
use App\Models\Owner;
use App\Models\OwnerChannelLink;
use App\Models\OwnerChannelLinkToken;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Facades\DB;

/**
 * Opt-in linking of an owner's Telegram / Viber / WhatsApp chat to ONE owner row (one practice).
 *
 *  1. Reception: staff issues a one-time, expiring token for the owner and channel (issueToken); the
 *     practice hands it over as a link / QR / code. Only the SHA-256 is stored.
 *  2. The owner opens the link; the provider webhook delivers the token with the sender's chat id ->
 *     complete(): creates the link, records the consent (consent_channels.<channel> = true).
 *  3. STOP / provider unsubscribe or block -> stop(): consent withdrawn (false), link stopped.
 * Everything is audited by ids only (never chat ids, tokens or message text).
 *
 * complete() and stop() look rows up across practices (a webhook knows only a token or a chat id), so
 * the CALLER runs them inside SystemContext, after the provider signature was verified.
 */
final class ChannelLinkService
{
    /** Channels that need the owner to link a chat first. */
    public const LINKABLE = ['telegram', 'viber', 'whatsapp'];

    public const TOKEN_PATTERN = '/^[A-Za-z0-9_-]{32}$/';

    public function __construct(private readonly AuditLogger $audit) {}

    /** @return string the PLAINTEXT token (exists only here and in what reception hands out) */
    public function issueToken(Owner $owner, string $channel, ?int $staffUserId = null): string
    {
        $token = rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');

        DB::transaction(function () use ($owner, $channel, $token, $staffUserId): void {
            // Only the newest token per owner + channel stays usable.
            OwnerChannelLinkToken::query()->withoutGlobalScope(TenantScope::class)
                ->where('owner_id', $owner->id)->where('channel', $channel)->whereNull('used_at')->delete();
            OwnerChannelLinkToken::query()->withoutGlobalScope(TenantScope::class)->create([
                'organization_id' => $owner->organization_id,
                'owner_id' => $owner->id,
                'created_by_user_id' => $staffUserId,
                'channel' => $channel,
                'token_hash' => self::hash($token),
                'expires_at' => now()->addMinutes((int) config('messaging.link_token_ttl_minutes', 60)),
            ]);
            $this->audit->record('owner.channel_link_issued', $owner, ['owner_id' => $owner->id, 'channel' => $channel], organizationId: $owner->organization_id, userId: $staffUserId, entityId: $owner->id);
        });

        return $token;
    }

    /** @return Owner|null the linked owner, null when the token is unknown / expired / used / the owner inactive */
    public function complete(string $channel, string $token, string $externalId): ?Owner
    {
        if (preg_match(self::TOKEN_PATTERN, $token) !== 1 || $externalId === '') {
            return null;
        }

        return DB::transaction(function () use ($channel, $token, $externalId): ?Owner {
            $row = OwnerChannelLinkToken::query()->withoutGlobalScope(TenantScope::class)
                ->where('token_hash', self::hash($token))->where('channel', $channel)->first();
            if ($row === null || $row->used_at !== null || $row->expires_at->isPast()) {
                return null;
            }

            // Atomic claim: two simultaneous deliveries cannot both complete.
            $claimed = OwnerChannelLinkToken::query()->withoutGlobalScope(TenantScope::class)->whereKey($row->id)->whereNull('used_at')->update(['used_at' => now()]);
            if ($claimed !== 1) {
                return null;
            }

            $owner = Owner::withoutGlobalScopes()->whereKey($row->owner_id)->where('is_active', true)->whereNull('anonymized_at')->first();
            if ($owner === null) {
                return null;
            }

            $attrs = [
                'external_id' => $externalId,
                'external_hash' => OwnerChannelLink::hashExternal($channel, $externalId),
                'status' => 'active', 'stopped_reason' => null, 'stopped_at' => null, 'linked_at' => now(),
            ];
            $link = OwnerChannelLink::query()->withoutGlobalScope(TenantScope::class)->where('owner_id', $owner->id)->where('channel', $channel)->first();
            $link !== null
                ? $link->forceFill($attrs)->save()
                : OwnerChannelLink::query()->withoutGlobalScope(TenantScope::class)->create($attrs + ['organization_id' => $owner->organization_id, 'owner_id' => $owner->id, 'channel' => $channel]);

            ChannelConsent::set($owner, $channel, true, $channel.'_link');
            $this->audit->record('owner.channel_linked', $owner, ['owner_id' => $owner->id, 'channel' => $channel], organizationId: $owner->organization_id, entityId: $owner->id);

            return $owner;
        });
    }

    /**
     * STOP / unsubscribe / block: withdraws the consent and stops every active link of this sender on this
     * channel (the same chat can be linked to more than one practice).
     *
     * @return int number of links stopped
     */
    public function stop(string $channel, string $externalId, string $reason = 'stop_command'): int
    {
        $links = OwnerChannelLink::query()->withoutGlobalScope(TenantScope::class)
            ->where('channel', $channel)->where('external_hash', OwnerChannelLink::hashExternal($channel, $externalId))
            ->where('status', 'active')->get();

        foreach ($links as $link) {
            $this->stopLink($link, $reason);
        }

        return $links->count();
    }

    public function stopLink(OwnerChannelLink $link, string $reason): void
    {
        $link->forceFill(['status' => 'stopped', 'stopped_reason' => $reason, 'stopped_at' => now()])->save();

        $owner = Owner::withoutGlobalScopes()->find($link->owner_id);
        if ($owner !== null) {
            ChannelConsent::set($owner, $link->channel, false, $link->channel.'_'.$reason);
            $this->audit->record('owner.channel_stopped', $owner, ['owner_id' => $owner->id, 'channel' => $link->channel, 'reason' => $reason], organizationId: $owner->organization_id, entityId: $owner->id);
        }
    }

    /** True the first time an event id is seen for a channel (provider retries return false). */
    public function claimEvent(string $channel, string $eventId): bool
    {
        return DB::table('channel_webhook_events')->insertOrIgnore([
            'channel' => $channel,
            'event_id' => mb_substr($eventId, 0, 120),
            'created_at' => now(),
        ]) === 1;
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
