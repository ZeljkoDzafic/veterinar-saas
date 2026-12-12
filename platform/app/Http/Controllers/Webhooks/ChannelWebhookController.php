<?php

namespace App\Http\Controllers\Webhooks;

use App\Domain\Messaging\ChannelEvent;
use App\Domain\Messaging\ChannelRegistry;
use App\Domain\Messaging\Channels\WhatsAppChannel;
use App\Domain\Messaging\LinkableChannel;
use App\Domain\Messaging\Linking\ChannelLinkService;
use App\Http\Controllers\Controller;
use App\Models\Owner;
use App\Support\Tenancy\SystemContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Inbound webhooks of the chat channels (Telegram / Viber / WhatsApp), spec 008. In order: the channel exists
 * and is available (else 404: the route does not reveal it), signature / secret verified over the RAW body
 * (else 401, body never logged), each provider event processed at most once (channel_webhook_events), LINK
 * events older than the replay window are dropped, then link / STOP. A STOP is never dropped for age.
 * Always 200 for a verified call (providers retry on anything else). The link/stop writes look rows up
 * across practices, so they run in the system scope, only AFTER the signature check.
 */
class ChannelWebhookController extends Controller
{
    public function __construct(private readonly ChannelRegistry $registry, private readonly ChannelLinkService $links) {}

    public function receive(Request $request, string $channel): JsonResponse|Response
    {
        $messaging = $this->registry->linkable($channel);
        abort_if($messaging === null || ! $messaging->webhookReady(), 404);

        // WhatsApp subscription handshake (GET)
        if ($request->isMethod('get')) {
            $answer = $messaging instanceof WhatsAppChannel ? $messaging->challenge($request) : null;
            abort_if($answer === null, 403);

            return response($answer, 200)->header('Content-Type', 'text/plain');
        }

        if (! $messaging->verifyWebhook($request)) {
            Log::warning('Channel webhook rejected', ['channel' => $channel, 'reason' => 'bad_signature']);

            return response()->json(['message' => 'unauthorized'], 401);
        }

        foreach ($messaging->parseWebhook($request) as $event) {
            try {
                SystemContext::run(function () use ($messaging, $channel, $event): void {
                    if (! $this->links->claimEvent($channel, $event->eventId)) {
                        return; // provider retry or replay
                    }
                    $this->handle($messaging, $channel, $event);
                });
            } catch (\Throwable $e) {
                Log::warning('Channel webhook event failed', ['channel' => $channel, 'error' => class_basename($e)]);
            }
        }

        return response()->json(['status' => 'ok']);
    }

    private function handle(LinkableChannel $messaging, string $channel, ChannelEvent $event): void
    {
        if ($event->kind === ChannelEvent::LINK) {
            $max = (int) config('messaging.webhook_max_age_seconds', 600);
            if ($event->timestamp !== null && $max > 0 && abs(now()->getTimestamp() - $event->timestamp) > $max) {
                return; // replayed or very late: the one-time token is short-lived anyway
            }
            $owner = $this->links->complete($channel, (string) $event->token, $event->externalId);
            $messaging->reply($event->externalId, $this->text($owner, $owner !== null ? 'linked' : 'invalid'));

            return;
        }

        if ($event->kind === ChannelEvent::STOP) {
            $this->links->stop($channel, $event->externalId);
            // Same answer whether or not anything was linked: no probing of who is linked.
            $messaging->reply($event->externalId, $this->text(null, 'stopped'));
        }
    }

    private function text(?Owner $owner, string $key): string
    {
        $locale = $owner?->preferred_language ?: (string) config('app.locale');

        return (string) __('messaging.chat.'.$key, [], $locale);
    }
}
