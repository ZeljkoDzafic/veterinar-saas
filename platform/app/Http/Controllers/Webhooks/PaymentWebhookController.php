<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

class PaymentWebhookController extends Controller
{
    public function stripe(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $webhookSecret = config('services.stripe.webhook_secret');

        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $webhookSecret);
        } catch (\UnexpectedValueException $e) {
            return response()->json(['error' => 'Invalid payload'], 400);
        } catch (SignatureVerificationException $e) {
            return response()->json(['error' => 'Invalid signature'], 400);
        }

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

        return response()->json(['received' => true]);
    }

    public function paypal(Request $request): JsonResponse
    {
        // Verify webhook signature
        $webhookId = config('services.paypal.webhook_id');
        $transmissionId = $request->header('Paypal-Transmission-Id');
        $transmissionTime = $request->header('Paypal-Transmission-Time');
        $certUrl = $request->header('Paypal-Cert-Url');
        $authAlgo = $request->header('Paypal-Auth-Algo');
        $transmissionSig = $request->header('Paypal-Transmission-Sig');
        $payload = $request->getContent();

        // TODO: Verify PayPal webhook signature
        $event = json_decode($payload, true);

        if ($event['event_type'] === 'PAYMENT.CAPTURE.COMPLETED') {
            $this->handlePayPalPaymentCompleted($event['resource']);
        }

        return response()->json(['received' => true]);
    }

    protected function handlePaymentSucceeded(object $paymentIntent): void
    {
        $payment = Payment::where('transaction_id', $paymentIntent->id)->first();
        if (! $payment) {
            Log::warning('Payment not found for Stripe payment_intent', ['id' => $paymentIntent->id]);

            return;
        }

        $payment->complete($paymentIntent->id);
        $payment->invoice->recordPayment($payment->amount, $payment->owner?->user ??
            User::whereHas('organizations', fn ($q) => $q->where('organizations.id', $payment->organization_id))->first());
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
