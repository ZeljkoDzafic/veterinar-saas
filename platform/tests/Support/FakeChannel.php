<?php

namespace Tests\Support;

use App\Domain\Messaging\ChannelFailed;
use App\Domain\Messaging\MessageChannel;
use App\Domain\Messaging\OutboundMessage;
use App\Domain\Messaging\Purpose;
use App\Models\Owner;

/** In-memory channel for cascade tests: records sends, can be unavailable, unreachable or failing. */
final class FakeChannel implements MessageChannel
{
    /** @var list<array{address: string, message: OutboundMessage}> */
    public array $sent = [];

    public function __construct(
        private readonly string $key,
        public bool $available = true,
        public ?string $address = 'addr',
        public bool $fails = false,
    ) {}

    public function key(): string
    {
        return $this->key;
    }

    public function available(Purpose $purpose): bool
    {
        return $this->available;
    }

    public function addressFor(Owner $owner): ?string
    {
        return $this->address;
    }

    public function send(string $address, OutboundMessage $message, Owner $owner): void
    {
        if ($this->fails) {
            throw new ChannelFailed("{$this->key} down");
        }
        $this->sent[] = ['address' => $address, 'message' => $message];
    }
}
