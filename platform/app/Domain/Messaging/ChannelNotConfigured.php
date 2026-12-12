<?php

namespace App\Domain\Messaging;

/** Fail-closed: a channel without flag or credentials never pretends to send. */
final class ChannelNotConfigured extends ChannelFailed
{
    public function __construct(string $channel)
    {
        parent::__construct("{$channel} channel is not configured; message not sent.");
    }
}
