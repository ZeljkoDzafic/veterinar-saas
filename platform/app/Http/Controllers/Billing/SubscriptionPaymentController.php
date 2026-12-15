<?php

namespace App\Http\Controllers\Billing;

use App\Domain\Billing\SubscriptionPayments\Gateway\CheckoutContext;
use App\Domain\Billing\SubscriptionPayments\Gateway\CheckoutSession;
use App\Domain\Billing\SubscriptionPayments\Gateway\PaymentGatewayException;
use App\Domain\Billing\SubscriptionPayments\SubscriptionPayments;
use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Nalog za uplatu pretplate (Filament Practice panel, samo org_admin). `start` otvara nalog za plan i vodi na stranicu naloga; `show` prikazuje uputstvo
 * (manual), ide na hostovanu stranicu (stripe) ili prikazuje formu (monri). Povratak sa stranice procesora nije dokaz uplate: plan se dodjeljuje tek
 * potpisanim webhookom ili rucnom potvrdom. Radi samo za otvoren nalog ORGANIZACIJE prijavljenog korisnika.
 */
class SubscriptionPaymentController extends Controller
{
    public function start(Request $request, string $plan, SubscriptionPayments $payments): RedirectResponse
    {
        $organization = $this->organization($request);

        try {
            $payment = $payments->request($organization, $plan, $request->user()?->id);
        } catch (PaymentGatewayException) {
            return redirect()->route('filament.practice.pages.plan')->with('subscription_payment_unavailable', true);
        }

        return redirect()->route('billing.payments.show', ['payment' => $payment->id]);
    }

    public function show(Request $request, string $payment, SubscriptionPayments $payments): View|RedirectResponse
    {
        $organization = $this->organization($request);
        $row = SubscriptionPayment::query()->where('organization_id', $organization->id)->whereKey($payment)->first();
        abort_unless($row instanceof SubscriptionPayment && $row->status === SubscriptionPayment::PENDING, 404);

        try {
            $session = $payments->checkout($row, new CheckoutContext(
                successUrl: route('billing.payments.result', ['outcome' => 'success']),
                cancelUrl: route('billing.payments.result', ['outcome' => 'cancelled']),
                callbackUrl: url('/api/webhooks/subscription-payments/'.$row->driver),
                description: (string) __('subscription_payments.purpose'),
                customerEmail: $request->user()?->email,
            ));
        } catch (PaymentGatewayException) {
            return view('billing.payment', ['payment' => $row, 'session' => null, 'form' => false]);
        }

        if ($session->type === CheckoutSession::REDIRECT && $session->url !== null) {
            return redirect()->away($session->url);
        }

        return view('billing.payment', ['payment' => $row, 'session' => $session, 'form' => $session->type === CheckoutSession::FORM]);
    }

    /** Povratak sa procesora: samo obavijest, nikad dokaz uplate. */
    public function result(string $outcome): RedirectResponse
    {
        return redirect()->route('filament.practice.pages.plan')->with('subscription_payment_returned', $outcome === 'success' ? 'success' : 'cancelled');
    }

    private function organization(Request $request): Organization
    {
        $user = $request->user();
        $id = app(TenantContext::class)->getTenantId();
        abort_unless($user instanceof User && $id !== null && $user->hasRoleInOrganization('org_admin', (int) $id), 403);

        return Organization::query()->findOrFail($id);
    }
}
