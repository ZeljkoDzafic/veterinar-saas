<?php

namespace App\Domain\Messaging\Linking;

use App\Domain\Messaging\ChannelConsent;
use App\Domain\Messaging\ChannelRegistry;
use App\Domain\Messaging\ChannelSettings;
use App\Models\Owner;
use App\Models\OwnerChannelLink;
use App\Models\OwnerChannelLinkToken;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantScope;

/**
 * C-12: the owner links and unlinks a chat channel (Telegram, Viber, WhatsApp) from the portal. Same
 * opt-in model as at reception: a one-time, expiring token is issued for THIS owner row (the portal
 * principal, never an id from the request) and the provider webhook completes the link. Unlinking
 * stops the link and withdraws the consent. Runs in the owner's practice context (the owner has no direct
 * write access to the link tables); every row touched is filtered by the owner id. Nothing here returns a
 * chat id or a stored token.
 */
final class OwnerChannelSelfService
{
    public function __construct(
        private readonly ChannelRegistry $registry,
        private readonly ChannelSettings $settings,
        private readonly ChannelLinkService $links,
        private readonly TenantContext $tenants,
    ) {}

    /** @return list<array{channel: string, available: bool, linked: bool, consent: bool|null, pending_until: string|null}> */
    public function overview(Owner $owner): array
    {
        return $this->inPractice($owner, function () use ($owner): array {
            $out = [];
            foreach (ChannelLinkService::LINKABLE as $key) {
                $channel = $this->registry->linkable($key);
                $link = OwnerChannelLink::query()->withoutGlobalScope(TenantScope::class)->where('owner_id', $owner->id)->where('channel', $key)->first();
                $pending = OwnerChannelLinkToken::query()->withoutGlobalScope(TenantScope::class)->where('owner_id', $owner->id)->where('channel', $key)
                    ->whereNull('used_at')->where('expires_at', '>', now())->orderByDesc('id')->first();
                $out[] = [
                    'channel' => $key,
                    'available' => $channel !== null && $channel->webhookReady() && $this->settings->enabledFor((int) $owner->organization_id, $key),
                    'linked' => $link !== null && $link->status === 'active',
                    'consent' => ChannelConsent::get($owner, $key),
                    'pending_until' => $pending?->expires_at->toIso8601String(),
                ];
            }

            return $out;
        });
    }

    /**
     * @return array{channel: string, deep_link: string, expires_at: string}|null null when the channel is unknown, not ready or off for the practice
     */
    public function startLink(Owner $owner, string $channel): ?array
    {
        $linkable = in_array($channel, ChannelLinkService::LINKABLE, true) ? $this->registry->linkable($channel) : null;
        if ($linkable === null || ! $linkable->webhookReady() || ! $this->settings->enabledFor((int) $owner->organization_id, $channel) || ! $owner->is_active || $owner->anonymized_at !== null) {
            return null;
        }

        return $this->inPractice($owner, function () use ($owner, $channel, $linkable): array {
            $token = $this->links->issueToken($owner, $channel, null);

            return [
                'channel' => $channel,
                'deep_link' => $linkable->deepLink($token),
                'expires_at' => now()->addMinutes((int) config('messaging.link_token_ttl_minutes', 60))->toIso8601String(),
            ];
        });
    }

    /** @return bool true when an active link was stopped (consent withdrawn) */
    public function unlink(Owner $owner, string $channel): bool
    {
        if (! in_array($channel, ChannelLinkService::LINKABLE, true)) {
            return false;
        }

        return $this->inPractice($owner, function () use ($owner, $channel): bool {
            // A pending, unused token must not be usable after the owner changed their mind.
            OwnerChannelLinkToken::query()->withoutGlobalScope(TenantScope::class)->where('owner_id', $owner->id)->where('channel', $channel)->whereNull('used_at')->delete();

            $link = OwnerChannelLink::query()->withoutGlobalScope(TenantScope::class)->where('owner_id', $owner->id)->where('channel', $channel)->where('status', 'active')->first();
            if ($link === null) {
                return false;
            }
            $this->links->stopLink($link, 'owner_unlinked');

            return true;
        });
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function inPractice(Owner $owner, callable $callback): mixed
    {
        return $this->tenants->runAs((int) $owner->organization_id, $callback);
    }
}
