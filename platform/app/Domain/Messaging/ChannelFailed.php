<?php

namespace App\Domain\Messaging;

/** Delivery problem of one channel. Messages never contain addresses, tokens or message text. */
class ChannelFailed extends \RuntimeException
{
    public static function http(string $channel, int $status): self
    {
        return new self("{$channel} delivery failed (HTTP {$status})");
    }
}
