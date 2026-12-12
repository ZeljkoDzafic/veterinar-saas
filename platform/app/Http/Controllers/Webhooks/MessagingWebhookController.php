<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\Owner;
use App\Support\Tenancy\SystemContext;
use App\Support\Tenancy\TenantScope;
use App\Support\Webhooks\Signature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Messaging channel webhooks (A-08). Every POST is authenticated by an HMAC signature over the
 * RAW body BEFORE any processing; while the secret is not configured the endpoint refuses
 * (503, fail-closed) instead of accepting unauthenticated traffic. Opt-in/out writes then run in
 * the system scope because the owner is found across organizations by phone number.
 */
class MessagingWebhookController extends Controller
{
    public function whatsapp(Request $request): JsonResponse|Response
    {
        $verifyToken = config('services.whatsapp.verify_token');
        $appSecret = config('services.whatsapp.app_secret');

        // Meta subscription handshake (GET)
        if ($request->isMethod('get')) {
            if (! $verifyToken) {
                return $this->notConfigured();
            }
            $given = (string) $request->query('hub_verify_token', $request->query('hub.verify_token', ''));
            $mode = $request->query('hub_mode', $request->query('hub.mode'));
            if ($mode === 'subscribe' && hash_equals((string) $verifyToken, $given)) {
                return response((string) $request->query('hub_challenge', $request->query('hub.challenge', '')), 200)
                    ->header('Content-Type', 'text/plain');
            }

            return response()->json(['error' => 'Forbidden'], 403);
        }

        if (! $appSecret) {
            return $this->notConfigured();
        }
        if (! Signature::hmacSha256Matches($request->getContent(), $request->header('X-Hub-Signature-256'), $appSecret, 'sha256=')) {
            return $this->invalidSignature('whatsapp');
        }

        SystemContext::run(function () use ($request) {
            foreach ($request->input('entry', []) as $item) {
                foreach ($item['changes'] ?? [] as $change) {
                    if (($change['field'] ?? '') === 'messages') {
                        $this->processWhatsAppMessage($change['value'] ?? []);
                    }
                }
            }
        });

        return response()->json(['status' => 'ok']);
    }

    public function viber(Request $request): JsonResponse
    {
        $token = config('services.viber.auth_token');
        if (! $token) {
            return $this->notConfigured();
        }
        if (! Signature::hmacSha256Matches($request->getContent(), $request->header('X-Viber-Content-Signature'), $token)) {
            return $this->invalidSignature('viber');
        }

        $event = $request->input('event');
        if ($event === 'subscribed') {
            Log::info('Viber user subscribed');
        } elseif ($event === 'unsubscribed') {
            Log::info('Viber user unsubscribed');
        }

        return response()->json(['status' => 'ok']);
    }

    /**
     * Generic SMS inbound webhook: HMAC-SHA256 hex of the raw body in X-Signature, keyed with
     * SMS_WEBHOOK_SECRET. NEPOTVRDJENO: confirm the provider's real scheme (Infobip signs/authenticates
     * differently) and adapt before enabling.
     */
    public function sms(Request $request): JsonResponse
    {
        $secret = config('services.sms.webhook_secret');
        if (! $secret) {
            return $this->notConfigured();
        }
        if (! Signature::hmacSha256Matches($request->getContent(), $request->header('X-Signature'), $secret)) {
            return $this->invalidSignature('sms');
        }

        $from = (string) $request->input('from', '');
        $text = (string) $request->input('text', '');

        SystemContext::run(function () use ($from, $text) {
            if (stripos($text, 'STOP') !== false || stripos($text, 'STANI') !== false) {
                $this->handleOptOut($from, 'sms');
            } elseif (stripos($text, 'START') !== false || stripos($text, 'POCNI') !== false) {
                $this->handleOptIn($from, 'sms');
            }
        });

        return response()->json(['status' => 'ok']);
    }

    protected function processWhatsAppMessage(array $value): void
    {
        foreach ($value['messages'] ?? [] as $message) {
            $from = (string) ($message['from'] ?? '');
            $text = (string) ($message['text']['body'] ?? '');

            if (($message['type'] ?? '') === 'text') {
                if (stripos($text, 'STOP') !== false || stripos($text, 'STANI') !== false) {
                    $this->handleOptOut($from, 'whatsapp');
                } elseif (stripos($text, 'START') !== false || stripos($text, 'POCNI') !== false) {
                    $this->handleOptIn($from, 'whatsapp');
                }
            }
        }
    }

    protected function handleOptIn(string $phone, string $channel): void
    {
        $this->setOptIn($phone, $channel, true);
    }

    protected function handleOptOut(string $phone, string $channel): void
    {
        $this->setOptIn($phone, $channel, false);
    }

    private function setOptIn(string $phone, string $channel, bool $in): void
    {
        $owners = Owner::withoutGlobalScope(TenantScope::class)->where('phone', $phone)->get();
        foreach ($owners as $owner) {
            $prefs = $owner->preferences ?? [];
            $prefs["{$channel}_opt_in"] = $in;
            $prefs[$in ? "{$channel}_opt_in_at" : "{$channel}_opt_out_at"] = now()->toIso8601String();
            // Same per-channel consent the cascade reads (spec 008): a STOP here withdraws it everywhere.
            $prefs['consent_channels'] = array_merge((array) ($prefs['consent_channels'] ?? []), [$channel => $in]);
            $owner->update(['preferences' => $prefs]);

            // Owner id only: phone numbers do not belong in application logs.
            Log::info("Owner opt-{$channel} change", ['owner_id' => $owner->id, 'opt_in' => $in]);
        }
    }

    private function notConfigured(): JsonResponse
    {
        return response()->json(['error' => 'Webhook not configured'], 503);
    }

    private function invalidSignature(string $channel): JsonResponse
    {
        Log::warning('Webhook rejected: invalid signature', ['channel' => $channel]);

        return response()->json(['error' => 'Invalid signature'], 403);
    }
}
