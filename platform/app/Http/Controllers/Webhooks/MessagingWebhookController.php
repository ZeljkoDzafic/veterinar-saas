<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\Owner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MessagingWebhookController extends Controller
{
    public function whatsapp(Request $request): JsonResponse
    {
        // Meta/WhatsApp Business API webhook
        $mode = $request->query('hub_mode');
        $token = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        if ($mode === 'subscribe' && $token === config('services.whatsapp.verify_token')) {
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        // Process incoming messages
        $entry = $request->input('entry', []);
        foreach ($entry as $item) {
            foreach ($item['changes'] ?? [] as $change) {
                if (($change['field'] ?? '') === 'messages') {
                    $this->processWhatsAppMessage($change['value'] ?? []);
                }
            }
        }

        return response()->json(['status' => 'ok']);
    }

    public function viber(Request $request): JsonResponse
    {
        // Viber webhook
        $event = $request->input('event');

        if ($event === 'subscribed') {
            $userId = $request->input('user.id');
            $this->handleViberSubscribed($userId);
        } elseif ($event === 'unsubscribed') {
            $userId = $request->input('user_id');
            $this->handleViberUnsubscribed($userId);
        } elseif ($event === 'message') {
            $this->processViberMessage($request->all());
        }

        return response()->json(['status' => 'ok']);
    }

    public function sms(Request $request): JsonResponse
    {
        // Infobip or generic SMS webhook
        $to = $request->input('to'); // Our number
        $from = $request->input('from'); // Sender
        $text = $request->input('text'); // Message

        // Process STOP/START commands for opt-in/out
        if (stripos($text, 'STOP') !== false || stripos($text, 'STANI') !== false) {
            $this->handleOptOut($from, 'sms');
        } elseif (stripos($text, 'START') !== false || stripos($text, 'POCNI') !== false) {
            $this->handleOptIn($from, 'sms');
        }

        return response()->json(['status' => 'ok']);
    }

    protected function processWhatsAppMessage(array $value): void
    {
        $contacts = $value['contacts'] ?? [];
        $messages = $value['messages'] ?? [];

        foreach ($messages as $message) {
            $from = $message['from'] ?? '';
            $text = $message['text']['body'] ?? '';
            $type = $message['type'] ?? '';

            if ($type === 'text') {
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
        $owner = Owner::where('phone', $phone)->first();
        if ($owner) {
            $prefs = $owner->preferences ?? [];
            $prefs["{$channel}_opt_in"] = true;
            $prefs["{$channel}_opt_in_at"] = now()->toIso8601String();
            $owner->update(['preferences' => $prefs]);

            Log::info("Owner opted in to {$channel}", ['owner_id' => $owner->id, 'phone' => $phone]);
        }
    }

    protected function handleOptOut(string $phone, string $channel): void
    {
        $owner = Owner::where('phone', $phone)->first();
        if ($owner) {
            $prefs = $owner->preferences ?? [];
            $prefs["{$channel}_opt_in"] = false;
            $prefs["{$channel}_opt_out_at"] = now()->toIso8601String();
            $owner->update(['preferences' => $prefs]);

            Log::info("Owner opted out of {$channel}", ['owner_id' => $owner->id, 'phone' => $phone]);
        }
    }

    protected function handleViberSubscribed(string $userId): void
    {
        // Store Viber user ID mapping if needed
        Log::info('Viber user subscribed', ['user_id' => $userId]);
    }

    protected function handleViberUnsubscribed(string $userId): void
    {
        Log::info('Viber user unsubscribed', ['user_id' => $userId]);
    }

    protected function processViberMessage(array $data): void
    {
        // Process incoming Viber message for opt-in/out
    }
}
