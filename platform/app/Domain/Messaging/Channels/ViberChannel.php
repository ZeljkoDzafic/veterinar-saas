<?php

namespace App\Domain\Messaging\Channels;

use App\Domain\Messaging\ChannelEvent;
use App\Domain\Messaging\ChannelFailed;
use App\Domain\Messaging\Linking\ChannelLinkService;
use App\Domain\Messaging\OutboundMessage;
use App\Models\Owner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Viber Bot / Public Account API. Linking: viber://pa?chatURI=<account uri>&context=<one-time token>
 * arrives as a `conversation_started` event whose `context` is the token. Every webhook call is signed
 * (X-Viber-Content-Signature = HMAC-SHA256 of the raw body with the account auth token).
 *
 * Messages to users outside the conversation window need Viber Business approval and a contract:
 * a commercial/operational matter, not verified here (docs/operations/CHANNELS.md).
 */
final class ViberChannel extends LinkedChannel
{
    public function key(): string
    {
        return 'viber';
    }

    protected function requiredKeys(): array
    {
        return ['auth_token', 'bot_uri', 'sender_name'];
    }

    public function deepLink(string $token): string
    {
        return 'viber://pa?chatURI='.rawurlencode((string) $this->config()['bot_uri']).'&context='.$token;
    }

    public function verifyWebhook(Request $request): bool
    {
        $secret = (string) ($this->config()['auth_token'] ?? '');

        return $secret !== '' && hash_equals(hash_hmac('sha256', $request->getContent(), $secret), (string) $request->header('X-Viber-Content-Signature', ''));
    }

    public function parseWebhook(Request $request): array
    {
        $b = (array) $request->json()->all();
        $event = (string) ($b['event'] ?? '');
        $eventId = 'vb:'.$event.':'.(string) ($b['message_token'] ?? '');
        if ($eventId === 'vb:'.$event.':') {
            return [];
        }
        $at = isset($b['timestamp']) ? intdiv((int) $b['timestamp'], 1000) : null; // Viber sends milliseconds

        if ($event === 'conversation_started') {
            $id = (string) ($b['user']['id'] ?? '');
            $ctx = (string) ($b['context'] ?? '');

            return $id !== '' && preg_match(ChannelLinkService::TOKEN_PATTERN, $ctx) === 1
                ? [new ChannelEvent(ChannelEvent::LINK, $eventId, $id, $ctx, $at)] : [];
        }
        if ($event === 'unsubscribed') {
            $id = (string) ($b['user_id'] ?? '');

            return $id !== '' ? [new ChannelEvent(ChannelEvent::STOP, $eventId, $id, null, $at)] : [];
        }
        if ($event === 'message') {
            $id = (string) ($b['sender']['id'] ?? '');
            $text = trim((string) ($b['message']['text'] ?? ''));

            return $id !== '' && preg_match('/^\/?(stop|stani|odjava)$/iu', $text) === 1 ? [new ChannelEvent(ChannelEvent::STOP, $eventId, $id, null, $at)] : [];
        }

        return [];
    }

    public function send(string $address, OutboundMessage $message, Owner $owner): void
    {
        $body = $this->post($address, $message->text);

        // 0 = ok; 6 = receiver is not subscribed (user left): withdraw, do not retry.
        $status = (int) ($body['status'] ?? -1);
        if ($status === 6) {
            $this->stopBecauseBlocked($owner, 'unsubscribed');
        }
        if ($status !== 0) {
            throw new ChannelFailed("viber rejected (status {$status})");
        }
    }

    public function reply(string $externalId, string $text): void
    {
        try {
            $this->post($externalId, $text);
        } catch (\Throwable $e) {
            $this->warn('Channel reply failed', $e);
        }
    }

    /** @return array<string, mixed> */
    private function post(string $receiver, string $text): array
    {
        $c = $this->config();
        try {
            $response = Http::withHeaders(['X-Viber-Auth-Token' => (string) $c['auth_token']])->asJson()
                ->timeout((int) ($c['timeout'] ?? 10))
                ->post(rtrim((string) ($c['api_base'] ?? 'https://chatapi.viber.com/pa'), '/').'/send_message', [
                    'receiver' => $receiver,
                    'min_api_version' => 1,
                    'sender' => ['name' => (string) $c['sender_name']],
                    'type' => 'text',
                    'text' => $text,
                ]);
        } catch (\Throwable $e) {
            throw new ChannelFailed('viber transport failed ('.class_basename($e).')');
        }
        if ($response->failed()) {
            throw ChannelFailed::http('viber', $response->status());
        }

        return (array) $response->json();
    }
}
