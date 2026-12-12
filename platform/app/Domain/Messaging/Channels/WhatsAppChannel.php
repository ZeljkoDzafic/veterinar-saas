<?php

namespace App\Domain\Messaging\Channels;

use App\Domain\Messaging\ChannelEvent;
use App\Domain\Messaging\ChannelFailed;
use App\Domain\Messaging\OutboundMessage;
use App\Domain\Messaging\Purpose;
use App\Models\Owner;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * WhatsApp Business Platform (Cloud API). Messages go out as pre-approved TEMPLATES (required outside the
 * 24 h customer-service window; Meta business verification and template approval are needed, not verified
 * here). One template per purpose (`templates.otp`, `templates.reminder`); without one the purpose is not
 * sent over WhatsApp and the cascade moves on. Linking: the owner opens wa.me/<business number>?text=<token>
 * and sends it; the webhook (X-Hub-Signature-256, HMAC-SHA256 with the app secret) delivers it.
 */
final class WhatsAppChannel extends LinkedChannel
{
    public function key(): string
    {
        return 'whatsapp';
    }

    protected function requiredKeys(): array
    {
        return ['access_token', 'phone_number_id', 'business_number', 'app_secret', 'verify_token'];
    }

    public function available(Purpose $purpose): bool
    {
        return $this->webhookReady() && $this->templateFor($purpose) !== '';
    }

    private function templateFor(Purpose $purpose): string
    {
        return trim((string) (($this->config()['templates'] ?? [])[$purpose->value] ?? ''));
    }

    public function deepLink(string $token): string
    {
        return 'https://wa.me/'.preg_replace('/\D/', '', (string) $this->config()['business_number']).'?text='.rawurlencode($token);
    }

    /** GET handshake: returns the challenge to echo, or null to refuse. */
    public function challenge(Request $request): ?string
    {
        $expected = (string) ($this->config()['verify_token'] ?? '');
        $given = (string) $request->query('hub_verify_token', $request->query('hub.verify_token', ''));
        $mode = $request->query('hub_mode', $request->query('hub.mode'));
        if ($expected === '' || $mode !== 'subscribe' || ! hash_equals($expected, $given)) {
            return null;
        }

        return (string) $request->query('hub_challenge', $request->query('hub.challenge', ''));
    }

    public function verifyWebhook(Request $request): bool
    {
        $secret = (string) ($this->config()['app_secret'] ?? '');

        return $secret !== '' && hash_equals('sha256='.hash_hmac('sha256', $request->getContent(), $secret), (string) $request->header('X-Hub-Signature-256', ''));
    }

    public function parseWebhook(Request $request): array
    {
        $events = [];
        foreach ((array) $request->json('entry', []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                foreach ((array) ($change['value']['messages'] ?? []) as $m) {
                    $id = (string) ($m['id'] ?? '');
                    $from = preg_replace('/\D/', '', (string) ($m['from'] ?? ''));
                    $text = trim((string) ($m['text']['body'] ?? ''));
                    $at = isset($m['timestamp']) ? (int) $m['timestamp'] : null;
                    if ($id === '' || $from === '' || $text === '') {
                        continue;
                    }
                    if (preg_match('/^\/?(stop|stani|odjava)$/iu', $text) === 1) {
                        $events[] = new ChannelEvent(ChannelEvent::STOP, 'wa:'.$id, $from, null, $at);
                    } elseif (preg_match('/(?<![A-Za-z0-9_-])([A-Za-z0-9_-]{32})(?![A-Za-z0-9_-])/', $text, $t) === 1) {
                        $events[] = new ChannelEvent(ChannelEvent::LINK, 'wa:'.$id, $from, $t[1], $at);
                    }
                }
            }
        }

        return $events;
    }

    public function send(string $address, OutboundMessage $message, Owner $owner): void
    {
        $c = $this->config();
        $template = $this->templateFor($message->purpose);
        if ($template === '') {
            throw new ChannelFailed('whatsapp template missing for '.$message->purpose->value);
        }

        $components = [[
            'type' => 'body',
            'parameters' => array_map(fn (string $v) => ['type' => 'text', 'text' => $v], $message->variables),
        ]];
        // Meta "authentication" templates carry the code in a copy-code button as well. NEPOTVRDJENO: confirm
        // against the approved template; switch off with WHATSAPP_OTP_CODE_BUTTON=false for a plain utility template.
        if ($message->purpose === Purpose::Otp && ($c['otp_code_button'] ?? true) === true) {
            $components[] = ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [['type' => 'text', 'text' => (string) ($message->variables[0] ?? '')]]];
        }

        $response = $this->post([
            'messaging_product' => 'whatsapp',
            'to' => $address,
            'type' => 'template',
            'template' => ['name' => $template, 'language' => ['code' => (string) ($c['template_language'] ?? 'hr')], 'components' => $components],
        ]);

        if ($response->failed()) {
            throw ChannelFailed::http('whatsapp', $response->status());
        }
    }

    public function reply(string $externalId, string $text): void
    {
        try {
            $this->post(['messaging_product' => 'whatsapp', 'to' => $externalId, 'type' => 'text', 'text' => ['body' => $text, 'preview_url' => false]]);
        } catch (\Throwable $e) {
            $this->warn('Channel reply failed', $e);
        }
    }

    /** @param array<string, mixed> $payload */
    private function post(array $payload): Response
    {
        $c = $this->config();
        try {
            return Http::withToken((string) $c['access_token'])->asJson()->timeout((int) ($c['timeout'] ?? 10))
                ->post(rtrim((string) ($c['graph_base'] ?? 'https://graph.facebook.com/v21.0'), '/').'/'.$c['phone_number_id'].'/messages', $payload);
        } catch (\Throwable $e) {
            throw new ChannelFailed('whatsapp transport failed ('.class_basename($e).')');
        }
    }
}
