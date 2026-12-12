<?php

namespace App\Domain\Messaging\Channels;

use App\Domain\Messaging\ChannelNotConfigured;
use App\Domain\Messaging\MessageChannel;
use App\Domain\Messaging\OutboundMessage;
use App\Domain\Messaging\Purpose;
use App\Models\Owner;

/** Default for unknown or unconfigured keys: reaches nobody and refuses to send. */
final class NullChannel implements MessageChannel
{
    public function __construct(private readonly string $key = 'null') {}

    public function key(): string
    {
        return $this->key;
    }

    public function available(Purpose $purpose): bool
    {
        return false;
    }

    public function addressFor(Owner $owner): ?string
    {
        return null;
    }

    public function send(string $address, OutboundMessage $message, Owner $owner): void
    {
        throw new ChannelNotConfigured($this->key);
    }
}
