<?php

namespace App\Domain\Messaging;

use App\Domain\Messaging\Channels\MailChannel;
use App\Domain\Messaging\Channels\NullChannel;
use App\Domain\Messaging\Channels\PushChannel;
use App\Domain\Messaging\Channels\SmsChannel;
use App\Domain\Messaging\Channels\TelegramChannel;
use App\Domain\Messaging\Channels\ViberChannel;
use App\Domain\Messaging\Channels\WhatsAppChannel;

/** The known channels by key. Unknown keys resolve to a NullChannel (never sends). Tests swap one in with use(). */
final class ChannelRegistry
{
    /** @var list<string> */
    public const KEYS = ['telegram', 'viber', 'whatsapp', 'sms', 'mail', 'push'];

    /** @var array<string, MessageChannel> */
    private array $channels = [];

    public function __construct()
    {
        $this->channels = [
            'telegram' => new TelegramChannel,
            'viber' => new ViberChannel,
            'whatsapp' => new WhatsAppChannel,
            'sms' => new SmsChannel,
            'mail' => new MailChannel,
            'push' => new PushChannel,
        ];
    }

    public function get(string $key): MessageChannel
    {
        return $this->channels[$key] ?? new NullChannel($key);
    }

    public function linkable(string $key): ?LinkableChannel
    {
        $channel = $this->channels[$key] ?? null;

        return $channel instanceof LinkableChannel ? $channel : null;
    }

    /** Replace a channel (tests, or a provider swap). */
    public function use(string $key, MessageChannel $channel): void
    {
        $this->channels[$key] = $channel;
    }

    /** @return list<string> channel keys of the configured order for this purpose (unknown keys dropped) */
    public function order(Purpose $purpose): array
    {
        return array_values(array_filter(
            array_unique((array) config('messaging.order.'.$purpose->value, [])),
            fn ($key) => in_array($key, self::KEYS, true),
        ));
    }
}
