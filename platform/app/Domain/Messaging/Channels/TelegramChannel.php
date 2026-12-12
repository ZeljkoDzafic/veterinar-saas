<?php

namespace App\Domain\Messaging\Channels;

use App\Domain\Messaging\ChannelEvent;
use App\Domain\Messaging\ChannelFailed;
use App\Domain\Messaging\OutboundMessage;
use App\Models\Owner;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Telegram Bot API. The owner links by opening https://t.me/<bot>?start=<one-time token>; the bot webhook
 * is registered with a `secret_token` and every call must carry it back in X-Telegram-Bot-Api-Secret-Token
 * (constant-time compare). Pattern ported from mojpsihoterapeut (ADR-0019).
 */
final class TelegramChannel extends LinkedChannel
{
    public function key(): string
    {
        return 'telegram';
    }

    protected function requiredKeys(): array
    {
        return ['bot_token', 'bot_username', 'webhook_secret'];
    }

    public function deepLink(string $token): string
    {
        return 'https://t.me/'.rawurlencode((string) $this->config()['bot_username']).'?start='.$token;
    }

    public function verifyWebhook(Request $request): bool
    {
        $secret = (string) ($this->config()['webhook_secret'] ?? '');

        return $secret !== '' && hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token', ''));
    }

    public function parseWebhook(Request $request): array
    {
        $u = (array) $request->json()->all();
        $eventId = 'tg:'.(string) ($u['update_id'] ?? '');
        if ($eventId === 'tg:') {
            return [];
        }

        // The user blocked the bot or left: treat as STOP.
        $member = $u['my_chat_member'] ?? null;
        if (is_array($member)) {
            $status = $member['new_chat_member']['status'] ?? '';
            $id = (string) ($member['chat']['id'] ?? '');

            return in_array($status, ['kicked', 'left'], true) && $id !== '' ? [new ChannelEvent(ChannelEvent::STOP, $eventId, $id)] : [];
        }

        $message = $u['message'] ?? null;
        if (! is_array($message) || ($message['chat']['type'] ?? '') !== 'private') {
            return [];
        }
        $id = (string) ($message['chat']['id'] ?? '');
        $text = trim((string) ($message['text'] ?? ''));
        if ($id === '' || $text === '') {
            return [];
        }
        $at = isset($message['date']) ? (int) $message['date'] : null;

        if (preg_match('/^\/start(?:@\w+)?\s+([A-Za-z0-9_-]{32})$/', $text, $m) === 1) {
            return [new ChannelEvent(ChannelEvent::LINK, $eventId, $id, $m[1], $at)];
        }
        if (preg_match('/^\/?(stop|stani|odjava)(?:@\w+)?$/iu', $text) === 1) {
            return [new ChannelEvent(ChannelEvent::STOP, $eventId, $id, null, $at)];
        }

        return [];
    }

    public function send(string $address, OutboundMessage $message, Owner $owner): void
    {
        $response = $this->post($address, $message->text, 'telegram transport failed');

        if ($response->status() === 403) {
            $this->stopBecauseBlocked($owner, 'blocked'); // the user blocked the bot: no more messages
        }
        if ($response->failed()) {
            throw ChannelFailed::http('telegram', $response->status());
        }
    }

    public function reply(string $externalId, string $text): void
    {
        try {
            $this->post($externalId, $text, 'telegram reply failed');
        } catch (\Throwable $e) {
            $this->warn('Channel reply failed', $e);
        }
    }

    private function post(string $chatId, string $text, string $failure): Response
    {
        $c = $this->config();
        try {
            return Http::asJson()->timeout((int) ($c['timeout'] ?? 10))->post(
                rtrim((string) ($c['api_base'] ?? 'https://api.telegram.org'), '/').'/bot'.$c['bot_token'].'/sendMessage',
                ['chat_id' => $chatId, 'text' => $text, 'disable_web_page_preview' => true],
            );
        } catch (\Throwable $e) {
            // The URL contains the bot token: never propagate the original message.
            throw new ChannelFailed($failure.' ('.class_basename($e).')');
        }
    }
}
