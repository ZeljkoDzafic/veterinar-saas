<?php

namespace App\Domain\Messaging\Channels;

use App\Domain\Messaging\ChannelFailed;
use App\Domain\Messaging\MessageChannel;
use App\Domain\Messaging\OutboundMessage;
use App\Domain\Messaging\Purpose;
use App\Domain\Push\PushNotifier;
use App\Models\Owner;

/** Push to the owner's registered devices. Reminders only: a login code never goes to a push notification. */
final class PushChannel implements MessageChannel
{
    public function key(): string
    {
        return 'push';
    }

    public function available(Purpose $purpose): bool
    {
        return $purpose === Purpose::Reminder
            && (bool) config('messaging.channels.push.enabled_reminder') === true
            && PushNotifier::enabled();
    }

    public function addressFor(Owner $owner): ?string
    {
        return app(PushNotifier::class)->canReach($owner) ? 'devices' : null;
    }

    public function send(string $address, OutboundMessage $message, Owner $owner): void
    {
        if (app(PushNotifier::class)->notifyOwner($owner) < 1) {
            throw new ChannelFailed('push not delivered');
        }
    }
}
