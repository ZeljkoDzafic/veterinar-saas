<?php

namespace App\Domain\Messaging;

use Illuminate\Http\Request;

/**
 * A chat channel that needs the OWNER to link their chat first (Telegram, Viber, WhatsApp). Linking is
 * opt-in: the owner opens a deep link (handed out at reception) carrying a one-time token; the provider
 * webhook (signature verified) turns that into a link plus a consent.
 */
interface LinkableChannel extends MessageChannel
{
    /** Flag on and credentials set: the channel can link chats and receive STOP (fail-closed otherwise). */
    public function webhookReady(): bool;

    /** Link that opens the bot/chat with the one-time token pre-filled (also the QR payload). */
    public function deepLink(string $token): string;

    /** Constant-time check of the provider's signature or secret header. False = reject (401). */
    public function verifyWebhook(Request $request): bool;

    /** @return list<ChannelEvent> */
    public function parseWebhook(Request $request): array;

    /** Best-effort confirmation text to the sender; never throws. */
    public function reply(string $externalId, string $text): void;
}
