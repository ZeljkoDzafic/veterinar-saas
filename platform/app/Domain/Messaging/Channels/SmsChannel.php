<?php

namespace App\Domain\Messaging\Channels;

use App\Domain\Messaging\MessageChannel;
use App\Domain\Messaging\OutboundMessage;
use App\Domain\Messaging\Purpose;
use App\Models\Owner;
use App\Support\Sms\NullSmsGateway;
use App\Support\Sms\SmsGateway;

/**
 * SMS: OPTIONAL and last in the order. Available only when SMS_ENABLED is on AND a gateway is configured
 * (NullSmsGateway = fail-closed). The product works without it.
 */
final class SmsChannel implements MessageChannel
{
    public function key(): string
    {
        return 'sms';
    }

    public function available(Purpose $purpose): bool
    {
        return (bool) config('messaging.channels.sms.enabled') === true && ! app(SmsGateway::class) instanceof NullSmsGateway;
    }

    public function addressFor(Owner $owner): ?string
    {
        $phone = preg_replace('/[\s\-()]/', '', (string) $owner->phone);

        return $phone !== null && $phone !== '' ? $phone : null;
    }

    public function send(string $address, OutboundMessage $message, Owner $owner): void
    {
        app(SmsGateway::class)->send($address, $message->text);
    }
}
