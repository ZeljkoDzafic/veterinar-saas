<?php

namespace App\Domain\Messaging;

use App\Models\Owner;

/**
 * One delivery channel (Telegram, Viber, WhatsApp, SMS, e-mail, push). A channel owns its provider
 * adapter; without flag and credentials `available()` is false and nothing is ever sent.
 */
interface MessageChannel
{
    public function key(): string;

    /** Platform level: switched on by its flag AND fully configured (fail-closed). */
    public function available(Purpose $purpose): bool;

    /** Address for this owner (decrypted chat id, phone, e-mail), or null when the owner is not reachable here. Never logged. */
    public function addressFor(Owner $owner): ?string;

    /** @throws ChannelFailed on any delivery problem */
    public function send(string $address, OutboundMessage $message, Owner $owner): void;
}
