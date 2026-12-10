<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Support\Tenancy\SystemContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

class PaymentWebhookController extends Controller
{
    public function stripe(Request $request): JsonResponse
    {
        $webhookSecret = config('services.stripe.webhook_secret');
        if (! $webhookSecret) {
            return response()->json(['error' => 'Webhook not configured'], 503);
        }

        try {
            $event = Webhook::constructEvent($request->getContent(), (string) $request->header('Stripe-Signature'), $webhookSecret);
        } catch (\UnexpectedValueException $e) {
            return response()->json(['error' => 'Invalid payload'], 400);
        } catch (SignatureVerificationException $e) {
            Log::warning('Webhook rejected: invalid signature', ['channel' => 'stripe']);

            return response()->json(['error' => 'Invalid signature'], 400);
        }

        // Authenticated: the payment is found across organizations by provider transaction id.
        SystemContext::run(function () use ($event) {
            switch ($event->type) {
                case 'payment_intent.succeeded':
                    $this->handlePaymentSucceeded($event->data->object);
                    break;
                case 'payment_intent.payment_failed':
                    $this->handlePaymentFailed($event->data->object);
                    break;
                case 'invoice.payment_succeeded':
                    $this->handleInvoicePaymentSucceeded($event->data->object);
                    break;
            }
        });

        return response()->json(['received' => true]);
    }

    public function paypal(Request $request): JsonResponse
    {
        $cfg = config('services.paypal');
        if (! ($cfg['webhook_id'] ?? null) || ! ($cfg['client_id'] ?? null) || ! ($cfg['client_secret'] ?? null)) {
            return response()->json(['error' => 'Webhook not configured'], 503);
        }

        $event = json_decode($request->getContent(), true);
        if (! is_array($event) || ! isset($event['event_type'])) {
            return response()->json(['error' => 'Invalid payload'], 400);
        }

        // PayPal verifies its own signature: we post the transmission headers and the event back.
        if (! $this->paypalSignatureIsValid($request, $event, $cfg)) {
            Log::warning('Webhook rejected: invalid signature', ['channel' => 'paypal']);

            return response()->json(['error' => 'Invalid signature'], 400);
        }

        if ($event['event_type'] === 'PAYMENT.CAPTURE.COMPLETED') {
            SystemContext::run(fn () => $this->handlePayPalPaymentCompleted($event['resource'] ?? []));
        }

        return response()->json(['received' => true]);
    }

    /** @param  array<string, mixed>  $event */
    private function paypalSignatureIsValid(Request $request, array $event, array $cfg): bool
    {
        $base = rtrim((string) $cfg['base_url'], '/');

        try {
            $token = Http::asForm()->withBasicAuth($cfg['client_id'], $cfg['client_secret'])->timeout(10)
                ->post($base.'/v1/oauth2/token', ['grant_type' => 'client_credentials'])
                ->throw()->json('access_token');

            $status = Http::withToken((string) $token)->timeout(10)
                ->post($base.'/v1/notifications/verify-webhook-signature', [
                    'auth_algo' => $request->header('Paypal-Auth-Algo'),
                    'cert_url' => $request->header('Paypal-Cert-Url'),
                    'transmission_id' => $request->header('Paypal-Transmission-Id'),
                    'transmission_sig' => $request->header('Paypal-Transmission-Sig'),
                    'transmission_time' => $request->header('Paypal-Transmission-Time'),
                    'webhook_id' => $cfg['webhook_id'],
                    'webhook_event' => $event,
                ])->throw()->json('verification_status');
        } catch (\Throwable $e) {
            // Cannot verify = not verified (fail-closed).
            return false;
        }

        return $status === 'SUCCESS';
    }

    protected function handlePaymentSucceeded(object $paymentIntent): void
    {
        $payment = Payment::where('transaction_id', $paymentIntent->id)->first();
        if (! $payment) {
            Log::warning('Payment not found for Stripe payment_intent', ['id' => $paymentIntent->id]);

            return;
        }

        // Providers retry deliveries: an already completed payment must not be recorded twice.
        // (complete() records the payment on the invoice itself.)
        if ($payment->status === 'completed') {
            return;
        }

        $payment->complete($paymentIntent->id);
    }

    protected function handlePaymentFailed(object $paymentIntent): void
    {
        $payment = Payment::where('transaction_id', $paymentIntent->id)->first();
        if ($payment) {
            $payment->update([
                'status' => 'failed',
                'provider_response' => array_merge($payment->provider_response ?? [], [
                    'failure_reason' => $paymentIntent->last_payment_error?->message ?? 'Unknown error',
                ]),
            ]);
        }
    }

    protected function handleInvoicePaymentSucceeded(object $stripeInvoice): void
    {
        // Handle subscription invoice payments if needed
    }

    protected function handlePayPalPaymentCompleted(array $resource): void
    {
        $customId = $resource['custom_id'] ?? null; // Our payment ID
        if (! $customId) {
            return;
        }

        $payment = Payment::find($customId);
        if ($payment) {
            $payment->complete($resource['id']);
        }
    }
}
