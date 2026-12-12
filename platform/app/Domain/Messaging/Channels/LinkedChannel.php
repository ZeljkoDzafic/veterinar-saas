<?php

namespace App\Domain\Messaging\Channels;

use App\Domain\Messaging\LinkableChannel;
use App\Domain\Messaging\Linking\ChannelLinkService;
use App\Domain\Messaging\Purpose;
use App\Models\Owner;
use App\Models\OwnerChannelLink;
use Illuminate\Support\Facades\Log;

/**
 * Shared behaviour of the chat channels. Fail-closed: `available()` needs the flag AND every credential
 * the provider requires; the address is the chat id the OWNER linked themselves. The providers are
 * third-party processors of the fact that a code/appointment exists: terms and DPA (Viber, WhatsApp:
 * also provider approval) are prerequisites before enabling in production, see docs/operations/CHANNELS.md.
 */
abstract class LinkedChannel implements LinkableChannel
{
    /** @return list<string> config keys that must be non-empty for the channel to exist */
    abstract protected function requiredKeys(): array;

    /** @return array<string, mixed> */
    protected function config(): array
    {
        return (array) config('messaging.channels.'.$this->key());
    }

    public function available(Purpose $purpose): bool
    {
        return $this->webhookReady();
    }

    /** Flag on and every credential set: enough to link chats and receive STOP, even before any template exists. */
    public function webhookReady(): bool
    {
        $c = $this->config();
        if (($c['enabled'] ?? false) !== true) {
            return false;
        }
        foreach ($this->requiredKeys() as $key) {
            if (trim((string) ($c[$key] ?? '')) === '') {
                return false;
            }
        }

        return true;
    }

    public function addressFor(Owner $owner): ?string
    {
        $id = OwnerChannelLink::query()->withoutGlobalScopes()
            ->where('owner_id', $owner->id)->where('channel', $this->key())->where('status', 'active')
            ->value('external_id');

        return is_string($id) && $id !== '' ? $id : null;
    }

    /** Provider says the user blocked / unsubscribed: stop sending and withdraw the consent. */
    protected function stopBecauseBlocked(Owner $owner, string $reason): void
    {
        try {
            $link = OwnerChannelLink::query()->withoutGlobalScopes()
                ->where('owner_id', $owner->id)->where('channel', $this->key())->where('status', 'active')->first();
            if ($link !== null) {
                app(ChannelLinkService::class)->stopLink($link, $reason);
            }
        } catch (\Throwable $e) {
            Log::warning('Channel stop failed', ['channel' => $this->key(), 'error' => class_basename($e)]);
        }
    }

    protected function warn(string $what, \Throwable $e): void
    {
        // Class only: transport errors can embed URLs, tokens and ids.
        Log::warning($what, ['channel' => $this->key(), 'error' => class_basename($e)]);
    }
}
