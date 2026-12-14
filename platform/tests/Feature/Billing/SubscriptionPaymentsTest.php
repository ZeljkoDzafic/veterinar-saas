<?php

namespace Tests\Feature\Billing;

use App\Domain\Billing\SubscriptionPayments\Events\PaymentConfirmed;
use App\Domain\Billing\SubscriptionPayments\Gateway\CheckoutContext;
use App\Domain\Billing\SubscriptionPayments\Gateway\PaymentGatewayException;
use App\Domain\Billing\SubscriptionPayments\Gateway\PaymentGatewayManager;
use App\Domain\Billing\SubscriptionPayments\SubscriptionPayments;
use App\Filament\Platform\Resources\SubscriptionPayments\Pages\ListSubscriptionPayments;
use App\Models\Organization;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/**
 * PAYMENTS_DRIVER=manual|monri|stripe (zadano manual): interni model uplate pretplate, rucna potvrda platform admina, potpisani webhookovi, `payment.confirmed`,
 * fail-closed i RLS.
 */
class SubscriptionPaymentsTest extends TestCase
{
    use PortFixtures;
    use UsesRlsRole;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'payments.driver' => 'manual',
            'payments.manual.bank_account' => 'BA39 1234 5678 9012 3456',
            'payments.manual.bank_name' => 'Test banka',
            'payments.company.legal_name' => 'Platforma d.o.o.',
            'payments.company.address' => 'Ulica 1, Banja Luka',
            'payments.stripe.secret_key' => null,
            'payments.stripe.webhook_secret' => null,
            'payments.monri.merchant_key' => null,
            'payments.monri.authenticity_token' => null,
        ]);
    }

    private function services(): SubscriptionPayments
    {
        return app(SubscriptionPayments::class);
    }

    private function clinic(string $name = 'Ambulanta Plati'): Organization
    {
        $org = $this->makeOrg($name);
        app(TenantContext::class)->setTenant($org);

        return $org;
    }

    private function platformAdmin(): User
    {
        $admin = $this->makeUser('padm-'.uniqid().'@example.test');
        $roleId = DB::table('roles')->where('key', 'platform_admin')->value('id')
            ?? DB::table('roles')->insertGetId(['key' => 'platform_admin', 'name' => 'Platform admin', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('user_roles')->insert(['user_id' => $admin->id, 'role_id' => $roleId]);

        return $admin;
    }

    #[Test]
    public function manualIsTheDefaultButInactiveWithoutRecipientDataAndUnknownDriversActivateNothing(): void
    {
        $this->assertSame('manual', (string) config('payments.driver'));
        $this->assertNotNull(app(PaymentGatewayManager::class)->active());

        config(['payments.manual.bank_account' => null]);
        $this->assertNull(app(PaymentGatewayManager::class)->active(), 'Bez racuna banke nalog se ne izdaje (fail-closed).');

        config(['payments.manual.bank_account' => '[POPUNITI]']);
        $this->assertNull(app(PaymentGatewayManager::class)->active(), 'Placeholder nije podatak.');

        config(['payments.manual.bank_account' => 'BA39', 'payments.driver' => 'paypal']);
        $this->assertNull(app(PaymentGatewayManager::class)->active());
    }

    #[Test]
    public function amountComesFromEnvOrPricingAndIsNeverInvented(): void
    {
        [$minor, $currency] = $this->services()->amountFor('standard');
        $this->assertSame(7900, $minor, 'config/pricing.php (79 KM, preporuka vlasnika).');
        $this->assertSame('BAM', $currency);

        config(['payments.amount_minor.standard' => '8000']);
        $this->assertSame(8000, $this->services()->amountFor('standard')[0], 'Env ima prednost.');

        config(['payments.amount_minor.standard' => null, 'payments.currency' => 'USD']);
        $this->expectException(PaymentGatewayException::class);
        $this->services()->amountFor('standard');
    }

    #[Test]
    public function unknownPlanHasNoOrder(): void
    {
        $this->expectException(PaymentGatewayException::class);
        $this->services()->amountFor('pilot');
    }

    #[Test]
    public function requestCreatesOnePendingOrderAndReusesItAndDoesNotChangeThePlan(): void
    {
        $org = $this->clinic();
        $before = $org->fresh()->plan_code;

        $first = $this->services()->request($org, 'standard');
        $this->assertSame('pending', $first->status);
        $this->assertSame(7900, $first->amount_minor);
        $this->assertMatchesRegularExpression('/^\d{10}$/', $first->reference_number);
        $this->assertNotNull($first->due_on);

        $this->assertSame($first->id, $this->services()->request($org, 'standard')->id, 'Ponovni zahtjev vraca isti nalog.');

        $other = $this->services()->request($org, 'group');
        $this->assertNotSame($first->id, $other->id);
        $this->assertSame(1, SubscriptionPayment::query()->where('organization_id', $org->id)->where('status', 'pending')->count());
        $this->assertSame('cancelled', $first->fresh()->status);
        $this->assertSame($before, $org->fresh()->plan_code, 'Nalog sam ne mijenja plan.');

        $session = $this->services()->checkout($other, new CheckoutContext('https://x.test/ok', 'https://x.test/no', 'https://x.test/cb', 'Pretplata'));
        $this->assertSame('instructions', $session->type);
        $this->assertSame('BA39 1234 5678 9012 3456', $session->instructions['account']);
        $this->assertSame('179,00 BAM', $session->instructions['amount']);
        $this->assertSame($other->reference_number, $session->instructions['reference']);
    }

    #[Test]
    public function onlyAPlatformAdminWithANoteConfirmsAndThatAssignsThePlanAuditsAndAnnounces(): void
    {
        $org = $this->clinic();
        $payment = $this->services()->request($org, 'standard');
        $plain = $this->makeUser('plain-'.uniqid().'@example.test');
        $admin = $this->platformAdmin();

        foreach ([[$plain->id, 'izvod'], [$admin->id, '   ']] as [$who, $note]) {
            try {
                $this->services()->confirmManually($payment, $who, $note);
                $this->fail('Potvrda mora biti odbijena.');
            } catch (PaymentGatewayException) {
                $this->assertSame('pending', $payment->fresh()->status);
            }
        }

        Event::fake([PaymentConfirmed::class]);
        $this->assertTrue($this->services()->confirmManually($payment, $admin->id, 'Izvod 12.12.'));

        $payment->refresh();
        $this->assertSame('paid', $payment->status);
        $this->assertSame($admin->id, $payment->confirmed_by_user_id);

        $organization = Organization::query()->findOrFail($org->id);
        $this->assertSame('standard', $organization->plan_code);
        $this->assertNotNull($organization->plan_assigned_at);
        $this->assertTrue($organization->subscription_ends_at->isAfter(now()->addDays(27)));

        Event::assertDispatched(PaymentConfirmed::class, fn (PaymentConfirmed $e): bool => $e->paymentId === (string) $payment->id
            && $e->organizationId === (string) $org->id && $e->amountMinor === 7900 && $e->currency === 'BAM' && $e->driver === 'manual' && $e->confirmedByUserId === (string) $admin->id);
        $this->assertSame(1, (int) DB::table('audit_logs')->where('event_type', 'subscription_payment.confirm_manual')->count());

        // Idempotentno: drugi poziv ne mijenja nista i ne objavljuje ponovo.
        $this->assertFalse($this->services()->confirmManually($payment, $admin->id, 'ponovo'));
        Event::assertDispatchedTimes(PaymentConfirmed::class, 1);
    }

    #[Test]
    public function monriWebhookIsSignedIdempotentChecksAmountAndManualHasNoWebhook(): void
    {
        config(['payments.driver' => 'monri', 'payments.monri.authenticity_token' => 'tok', 'payments.monri.merchant_key' => 'secret-key']);
        $org = $this->clinic();
        $payment = $this->services()->request($org, 'standard');

        $session = $this->services()->checkout($payment, new CheckoutContext('https://x.test/ok', 'https://x.test/no', 'https://x.test/cb', 'Pretplata'));
        $this->assertSame('form', $session->type);
        $this->assertSame(hash('sha512', 'secret-key'.$payment->reference_number.'7900BAM'), $session->fields['digest']);

        $body = json_encode(['id' => 'tx-1', 'order_number' => $payment->reference_number, 'status' => 'approved', 'response_code' => '0000', 'amount' => 7900, 'currency' => 'BAM'], JSON_THROW_ON_ERROR);
        $sign = fn (string $b): array => ['CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'WP3-callback-digest '.hash('sha512', 'secret-key'.$b)];
        $url = '/api/webhooks/subscription-payments/monri';

        $this->call('POST', $url, [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'WP3-callback-digest bad'], $body)->assertStatus(400);
        $this->assertSame('pending', $payment->fresh()->status);

        // Nepodudaran iznos: potpis vazi, ali nista se ne dodjeljuje.
        $wrong = str_replace(['7900', 'tx-1'], ['100', 'tx-0'], $body);
        $this->call('POST', $url, [], [], [], $sign($wrong), $wrong)->assertOk();
        $this->assertSame('pending', $payment->fresh()->status);

        Event::fake([PaymentConfirmed::class]);
        $this->call('POST', $url, [], [], [], $sign($body), $body)->assertOk();
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('standard', Organization::query()->findOrFail($org->id)->plan_code);

        $this->call('POST', $url, [], [], [], $sign($body), $body)->assertOk()->assertSee('duplicate');
        Event::assertDispatchedTimes(PaymentConfirmed::class, 1);

        config(['payments.driver' => 'manual']);
        $this->call('POST', '/api/webhooks/subscription-payments/manual', [], [], [], $sign($body), $body)->assertNotFound();
        $this->call('POST', $url, [], [], [], $sign($body), $body)->assertNotFound();
    }

    #[Test]
    public function stripeWebhookUsesTheLibrarySignatureAndTheInternalOrder(): void
    {
        config(['payments.driver' => 'stripe', 'payments.stripe.secret_key' => 'sk_test_x', 'payments.stripe.webhook_secret' => 'whsec_test']);
        $org = $this->clinic();
        $payment = $this->services()->request($org, 'standard');

        $payload = json_encode(['id' => 'evt_1', 'object' => 'event', 'type' => 'checkout.session.completed', 'data' => ['object' => [
            'id' => 'cs_1', 'object' => 'checkout.session', 'client_reference_id' => $payment->reference_number, 'payment_status' => 'paid',
            'amount_total' => 7900, 'currency' => 'bam', 'payment_intent' => 'pi_1',
        ]]], JSON_THROW_ON_ERROR);
        $t = time();
        $signature = 't='.$t.',v1='.hash_hmac('sha256', $t.'.'.$payload, 'whsec_test');
        $server = fn (string $sig): array => ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => $sig];
        $url = '/api/webhooks/subscription-payments/stripe';

        $this->call('POST', $url, [], [], [], $server('t='.$t.',v1=bad'), $payload)->assertStatus(400);
        $this->assertSame('pending', $payment->fresh()->status);

        $this->call('POST', $url, [], [], [], $server($signature), $payload)->assertOk();
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('pi_1', $payment->fresh()->provider_reference);
        $this->assertSame('standard', Organization::query()->findOrFail($org->id)->plan_code);

        $this->call('POST', $url, [], [], [], $server($signature), $payload)->assertOk()->assertSee('duplicate');
        $this->assertSame(1, SubscriptionPayment::query()->where('organization_id', $org->id)->where('status', 'paid')->count());
    }

    #[Test]
    public function rlsIsolatesPaymentsPerOrganizationUnderTheAppRole(): void
    {
        $a = $this->clinic('RLS A');
        $this->services()->request($a, 'standard');
        $b = $this->clinic('RLS B');
        $this->services()->request($b, 'standard');

        $flags = DB::selectOne("SELECT relrowsecurity, relforcerowsecurity FROM pg_class WHERE relname = 'subscription_payments'");
        $this->assertTrue((bool) $flags->relrowsecurity && (bool) $flags->relforcerowsecurity);

        $this->actAsAppRole();
        $this->setDbContext(null);
        $this->assertSame(0, (int) DB::scalar('SELECT count(*) FROM subscription_payments'));

        $this->setDbContext($a->id);
        $this->assertSame([$a->id], array_values(array_unique(array_map('intval', array_column(DB::select('SELECT organization_id FROM subscription_payments'), 'organization_id')))));
        $this->assertSame(0, DB::update('UPDATE subscription_payments SET status = ? WHERE organization_id = ?', ['paid', $b->id]));
    }

    #[Test]
    public function platformPanelListsAndConfirmsButAnOrdinaryUserCannotOpenIt(): void
    {
        $org = $this->clinic('Panel Ambulanta');
        $payment = $this->services()->request($org, 'standard');
        $admin = $this->platformAdmin();

        Filament::setCurrentPanel(Filament::getPanel('platform'));
        $this->actingAs($admin);
        app(TenantContext::class)->markPlatformAdmin();

        Livewire::test(ListSubscriptionPayments::class)
            ->assertCanSeeTableRecords([$payment])
            ->callTableAction('confirm_manual', $payment, ['note' => 'Izvod'])
            ->assertHasNoTableActionErrors();

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('standard', Organization::query()->findOrFail($org->id)->plan_code);
    }
}
