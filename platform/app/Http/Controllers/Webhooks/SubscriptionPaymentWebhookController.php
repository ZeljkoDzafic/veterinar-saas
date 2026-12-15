<?php

namespace App\Http\Controllers\Webhooks;

use App\Domain\Billing\SubscriptionPayments\Gateway\PaymentGatewayException;
use App\Domain\Billing\SubscriptionPayments\SubscriptionPayments;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * `POST /api/webhooks/subscription-payments/{driver}`: potpisan webhook naplate PRETPLATE platforme (monri, stripe). Potpis nad SIROVIM tijelom se provjerava
 * PRIJE ikakve izmjene; nepoznat/neaktivan driver ili driver bez webhooka je 404, los potpis 400, duplikat 200 (bez nove dodjele). Odvojeno od
 * PaymentWebhookController (naplata racuna vlasnika ambulanti).
 */
class SubscriptionPaymentWebhookController extends Controller
{
    public function __invoke(Request $request, string $driver, SubscriptionPayments $payments): Response
    {
        $headers = [];

        foreach ($request->headers->all() as $name => $values) {
            $headers[strtolower((string) $name)] = (string) ($values[0] ?? '');
        }

        try {
            $outcome = $payments->handleWebhook($driver, $request->getContent(), $headers);
        } catch (PaymentGatewayException $e) {
            return response('', $e->reason === PaymentGatewayException::INVALID_SIGNATURE ? 400 : 404);
        }

        Log::info('subscription_payment.webhook', ['driver' => $driver, 'outcome' => $outcome]);

        return response($outcome === 'duplicate' ? 'duplicate' : 'ok', 200);
    }
}
