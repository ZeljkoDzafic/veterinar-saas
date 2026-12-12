<?php

namespace App\Domain\Messaging;

/** What a provider webhook means to us after signature verification and parsing. */
final readonly class ChannelEvent
{
    public const LINK = 'link';

    public const STOP = 'stop';

    public function __construct(
        public string $kind,
        public string $eventId,      // provider's own id: idempotency key
        public string $externalId,   // chat id / viber user id / wa id
        public ?string $token = null,
        public ?int $timestamp = null, // unix seconds, when the provider says it happened
    ) {}
}
