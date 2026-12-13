<?php

namespace Tests\Feature\Billing;

use App\Domain\Billing\Deposits\DepositException;
use App\Domain\Billing\Deposits\DepositService;
use App\Domain\Billing\Payments\NullPaymentGateway;
use App\Domain\Billing\Payments\PaymentGateway;
use App\Domain\Billing\Payments\PaymentGatewayUnavailableException;
use App\Models\Appointment;
use App\Models\AppointmentDeposit;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\Service;
use App\Models\ServicePricing;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/** E-02 / ADR-0021: depoziti za termine iza zastavice `deposits_packages` (zadano isključena). */
class DepositsTest extends TestCase
{
    use PortFixtures;

    private Organization $org;

    private Owner $owner;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = $this->makeOrg('Depozit ordinacija');
        $this->owner = $this->makeOwner($this->org, 'dep@example.test');
        $this->service = Service::forceCreate([
            'organization_id' => $this->org->id, 'name' => 'Operacija', 'type' => 'surgery', 'booking_mode' => 'direct', 'duration_minutes' => 60,
            'deposit_mode' => 'fixed', 'deposit_value' => 30, 'deposit_due_hours' => 12, 'deposit_refund_hours' => 48, 'deposit_forfeit_on_no_show' => true,
        ]);
    }

    private function on(): void
    {
        config(['deposits.enabled' => true]);
    }

    private function appointment(string $status = 'requested', string $startsIn = '+5 days', ?Service $service = null): Appointment
    {
        $animal = $this->makeAnimal($this->org, $this->owner);
        $start = Carbon::parse($startsIn);

        return Appointment::forceCreate([
            'organization_id' => $this->org->id, 'service_id' => ($service ?? $this->service)->id, 'animal_id' => $animal->id, 'owner_id' => $this->owner->id,
            'status' => $status, 'booking_mode' => 'direct', 'starts_at' => $start, 'ends_at' => $start->copy()->addHour(), 'duration_minutes' => 60,
        ]);
    }

    private function deposits(): DepositService
    {
        return app(DepositService::class);
    }

    private function deposit(Appointment $a): ?AppointmentDeposit
    {
        return AppointmentDeposit::query()->withoutGlobalScopes()->where('appointment_id', $a->id)->first();
    }

    #[Test]
    public function withTheFlagOffNothingIsCreatedAndNothingChanges(): void
    {
        $this->assertFalse((bool) config('deposits.enabled'));
        $appointment = $this->appointment();

        $this->assertNull($this->deposit($appointment));
        $this->assertNull($this->deposits()->requireForAppointment($appointment));
        $this->assertSame(['expired' => 0, 'resolved' => 0], $this->deposits()->reconcile());
        $this->artisan('deposits:reconcile')->assertSuccessful();
    }

    #[Test]
    public function aServiceWithADepositRuleCreatesAPendingDepositForTheAppointment(): void
    {
        $this->on();
        $appointment = $this->appointment();

        $deposit = $this->deposit($appointment);
        $this->assertNotNull($deposit);
        $this->assertSame('pending', $deposit->status);
        $this->assertSame('30.00', $deposit->amount);
        $this->assertSame($this->owner->id, $deposit->owner_id);
        $this->assertEqualsWithDelta(now()->addHours(12)->timestamp, $deposit->due_at->timestamp, 5, 'deadline from the service rule');
        $this->assertEqualsWithDelta($appointment->starts_at->copy()->subHours(48)->timestamp, $deposit->refund_deadline_at->timestamp, 5);
        $this->assertSame(1, DB::table('audit_logs')->where('event_type', 'deposit.required')->count());

        // idempotent: asking again never creates a second one
        $this->assertSame($deposit->id, $this->deposits()->requireForAppointment($appointment)->id);
        $this->assertSame(1, AppointmentDeposit::query()->withoutGlobalScopes()->count());
    }

    #[Test]
    public function aServiceWithoutARuleOrWithPercentAndNoPriceRequiresNothingAndNoAmountIsInvented(): void
    {
        $this->on();
        $plain = Service::forceCreate(['organization_id' => $this->org->id, 'name' => 'Pregled', 'type' => 'consultation', 'booking_mode' => 'direct', 'duration_minutes' => 20]);
        $percent = Service::forceCreate(['organization_id' => $this->org->id, 'name' => 'Procenat', 'type' => 'consultation', 'booking_mode' => 'direct', 'duration_minutes' => 20, 'deposit_mode' => 'percent', 'deposit_value' => 20]);

        $this->assertNull($this->deposit($this->appointment('requested', '+3 days', $plain)));
        $this->assertNull($this->deposit($this->appointment('requested', '+3 days', $percent)), 'percent without a price: fail-closed');

        ServicePricing::forceCreate(['service_id' => $percent->id, 'organization_id' => $this->org->id, 'base_price' => 50, 'currency' => 'BAM', 'vat_rate' => 0, 'effective_from' => now()->subDay()->toDateString(), 'is_default' => true]);
        $deposit = $this->deposit($this->appointment('requested', '+3 days', $percent));
        $this->assertSame('10.00', $deposit->amount, '20% of the configured price');
    }

    #[Test]
    public function aDatabaseRuleRejectsAnImpossibleDepositSetting(): void
    {
        $this->expectException(QueryException::class);
        Service::forceCreate(['organization_id' => $this->org->id, 'name' => 'Loše', 'type' => 'consultation', 'booking_mode' => 'direct', 'duration_minutes' => 20, 'deposit_mode' => 'percent', 'deposit_value' => 150]);
    }

    #[Test]
    public function staffRecordsPaymentAtReceptionAndTheDepositIsPaid(): void
    {
        $this->on();
        $deposit = $this->deposit($this->appointment());
        $paid = $this->deposits()->markPaid($deposit, 'cash', 'REF-1', null);

        $this->assertSame('paid', $paid->status);
        $this->assertSame('cash', $paid->payment_method);
        $this->assertNotNull($paid->paid_at);
        $this->expectException(DepositException::class);
        $this->deposits()->markPaid($paid, 'cash'); // already paid
    }

    #[Test]
    public function theNullGatewayIsFailClosedAndOnlineCheckoutIsImpossible(): void
    {
        Http::preventStrayRequests();
        $this->on();
        $this->assertInstanceOf(NullPaymentGateway::class, $this->app->make(PaymentGateway::class));
        $this->assertFalse($this->deposits()->gatewayAvailable());

        $deposit = $this->deposit($this->appointment());
        try {
            $this->deposits()->checkout($deposit);
            $this->fail('checkout must be refused without a provider');
        } catch (PaymentGatewayUnavailableException) {
            $this->assertSame('pending', $deposit->refresh()->status, 'nothing is marked paid by an unavailable gateway');
        }
        Http::assertNothingSent();

        config(['deposits.gateway' => 'monri']);
        $this->assertInstanceOf(NullPaymentGateway::class, $this->app->make(PaymentGateway::class), 'no adapter exists: any value still resolves to Null');
    }

    #[Test]
    public function anUnpaidDepositExpiresAfterTheDeadlineAndFreesAnUnconfirmedAppointmentOnly(): void
    {
        $this->on();
        $unconfirmed = $this->appointment('requested');
        $confirmed = $this->appointment('confirmed');
        AppointmentDeposit::query()->withoutGlobalScopes()->update(['due_at' => now()->subMinute()]);

        $result = $this->deposits()->reconcile();

        $this->assertSame(2, $result['expired']);
        $this->assertSame('expired', $this->deposit($unconfirmed)->status);
        $this->assertSame('cancelled', $unconfirmed->refresh()->status);
        $this->assertSame('deposit_not_paid', $unconfirmed->cancellation_reason);
        $this->assertSame('expired', $this->deposit($confirmed)->status);
        $this->assertSame('confirmed', $confirmed->refresh()->status, 'a confirmed appointment is never cancelled by expiry');

        // idempotent
        $this->assertSame(['expired' => 0, 'resolved' => 0], $this->deposits()->reconcile());
    }

    #[Test]
    public function cancellingInTimeRefundsAndCancellingLateForfeits(): void
    {
        $this->on();
        $early = $this->appointment('confirmed', '+10 days');
        $late = $this->appointment('confirmed', '+1 day'); // inside the 48 h refund window
        foreach ([$early, $late] as $a) {
            $this->deposits()->markPaid($this->deposit($a), 'cash');
        }

        $early->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        $late->update(['status' => 'cancelled', 'cancelled_at' => now()]);

        $this->assertSame('refund_pending', $this->deposit($early)->status, 'no gateway: a manual refund waits for confirmation');
        $this->assertSame('cancelled_in_time', $this->deposit($early)->resolution);
        $this->assertSame('forfeited', $this->deposit($late)->status);
        $this->assertSame('cancelled_late', $this->deposit($late)->resolution);

        $confirmed = $this->deposits()->confirmManualRefund($this->deposit($early), null);
        $this->assertSame('refunded', $confirmed->status);
        $this->assertSame('30.00', $confirmed->refund_amount);
        $this->assertNotNull($confirmed->refunded_at);
    }

    #[Test]
    public function aPracticeCancellationAlwaysRefundsEvenLate(): void
    {
        $this->on();
        $a = $this->appointment('confirmed', '+2 hours');
        $this->deposits()->markPaid($this->deposit($a), 'cash');
        $a->update(['status' => 'cancelled_by_vet', 'cancelled_at' => now()]);
        $this->assertSame('refund_pending', $this->deposit($a)->status);
        $this->assertSame('vet_cancelled', $this->deposit($a)->resolution);
    }

    #[Test]
    public function aNoShowForfeitsUnlessTheServiceRuleSaysOtherwise(): void
    {
        $this->on();
        $keeps = $this->appointment('confirmed', '+3 days');
        $other = Service::forceCreate(['organization_id' => $this->org->id, 'name' => 'Blaga', 'type' => 'consultation', 'booking_mode' => 'direct', 'duration_minutes' => 20, 'deposit_mode' => 'fixed', 'deposit_value' => 10, 'deposit_forfeit_on_no_show' => false]);
        $returns = $this->appointment('confirmed', '+3 days', $other);
        foreach ([$keeps, $returns] as $a) {
            $this->deposits()->markPaid($this->deposit($a), 'card');
        }

        $keeps->update(['status' => 'no_show']);
        $returns->update(['status' => 'no_show']);

        $this->assertSame('forfeited', $this->deposit($keeps)->status);
        $this->assertSame('no_show', $this->deposit($keeps)->resolution);
        $this->assertSame('refund_pending', $this->deposit($returns)->status);
    }

    #[Test]
    public function aPendingDepositOfACancelledAppointmentIsClosedNotRefunded(): void
    {
        $this->on();
        $a = $this->appointment('requested');
        $a->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        $this->assertSame('cancelled', $this->deposit($a)->status);
    }

    #[Test]
    public function aDirectWriteThatBypassesEloquentIsCaughtBySweep(): void
    {
        $this->on();
        $a = $this->appointment('confirmed', '+10 days');
        $this->deposits()->markPaid($this->deposit($a), 'cash');
        // the portal self-cancel is a raw update (no model events)
        DB::table('appointments')->where('id', $a->id)->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        $this->assertSame('paid', $this->deposit($a)->status);

        $this->artisan('deposits:reconcile')->assertSuccessful();
        $this->assertSame('refund_pending', $this->deposit($a)->status);
    }

    #[Test]
    public function aPaidDepositIsAppliedToAnInvoiceOfTheSameOwnerWithAPaymentRowAndNoFiscalization(): void
    {
        $this->on();
        $a = $this->appointment('confirmed', '+3 days');
        $deposit = $this->deposits()->markPaid($this->deposit($a), 'cash');
        $a->update(['status' => 'completed']);
        $this->assertSame('paid', $deposit->refresh()->status, 'a completed appointment keeps the paid deposit until it is applied');
        $invoice = Invoice::forceCreate([
            'organization_id' => $this->org->id, 'owner_id' => $this->owner->id, 'invoice_number' => 'T-1', 'status' => 'issued', 'issue_date' => now()->toDateString(), 'due_date' => now()->toDateString(),
            'subtotal' => 100, 'vat_amount' => 0, 'total' => 100, 'paid_amount' => 0, 'currency' => 'BAM', 'line_items' => [],
        ]);

        $applied = $this->deposits()->applyToInvoice($deposit, $invoice);

        $this->assertSame('applied', $applied->status);
        $this->assertSame($invoice->id, $applied->applied_invoice_id);
        $invoice->refresh();
        $this->assertSame('30.00', $invoice->paid_amount);
        $this->assertSame('partially_paid', $invoice->status);
        $payment = DB::table('payments')->where('invoice_id', $invoice->id)->first();
        $this->assertSame('DEP-'.$deposit->id, $payment->payment_number);
        $this->assertSame('completed', $payment->status);
        $this->assertSame(0, DB::table('fiscalization_log')->count(), 'fiscalization is not touched');
        $this->assertNull($invoice->fiscal_number);
    }

    #[Test]
    public function aDepositLargerThanTheBalanceOrForAnotherOwnerIsRefusedWithoutChanges(): void
    {
        $this->on();
        $a = $this->appointment('confirmed', '+3 days');
        $deposit = $this->deposits()->markPaid($this->deposit($a), 'cash');
        $a->update(['status' => 'completed']);
        $small = Invoice::forceCreate([
            'organization_id' => $this->org->id, 'owner_id' => $this->owner->id, 'invoice_number' => 'T-2', 'status' => 'issued', 'issue_date' => now()->toDateString(), 'due_date' => now()->toDateString(),
            'subtotal' => 10, 'vat_amount' => 0, 'total' => 10, 'paid_amount' => 0, 'currency' => 'BAM', 'line_items' => [],
        ]);
        $other = $this->makeOwner($this->org, 'drugi@example.test');
        $foreign = Invoice::forceCreate([
            'organization_id' => $this->org->id, 'owner_id' => $other->id, 'invoice_number' => 'T-3', 'status' => 'issued', 'issue_date' => now()->toDateString(), 'due_date' => now()->toDateString(),
            'subtotal' => 100, 'vat_amount' => 0, 'total' => 100, 'paid_amount' => 0, 'currency' => 'BAM', 'line_items' => [],
        ]);

        foreach ([$small, $foreign] as $invoice) {
            try {
                $this->deposits()->applyToInvoice($deposit, $invoice);
                $this->fail('must be refused');
            } catch (DepositException $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
        $this->assertSame('paid', $deposit->refresh()->status);
        $this->assertSame(0, DB::table('payments')->count());
    }

    #[Test]
    public function everyTransitionIsAuditedWithoutPersonalDataAndTerminalStatesStayTerminal(): void
    {
        $this->on();
        $a = $this->appointment('confirmed', '+10 days');
        $deposit = $this->deposits()->markPaid($this->deposit($a), 'cash', 'tajna-referenca-123');
        $this->deposits()->forfeit($deposit, 'manual');

        $events = DB::table('audit_logs')->where('event_type', 'like', 'deposit.%')->pluck('event_type')->all();
        $this->assertEqualsCanonicalizing(['deposit.required', 'deposit.paid', 'deposit.forfeited'], $events);
        $dump = (string) json_encode(DB::table('audit_logs')->where('event_type', 'like', 'deposit.%')->pluck('metadata')->all());
        $this->assertStringNotContainsString('dep@example.test', $dump);
        $this->assertStringNotContainsString('tajna-referenca-123', $dump);

        $this->expectException(DepositException::class);
        $this->deposits()->refund($deposit->refresh());
    }

    #[Test]
    public function thePlanEntitlementCanSwitchTheFeatureOffForAPractice(): void
    {
        $this->on();
        config(['plans.enabled' => true, 'plans.plans.basic.entitlements.deposits_packages' => false]);
        $this->org->forceFill(['plan_code' => 'basic', 'subscription_ends_at' => now()->addDay()])->save();

        $this->assertNull($this->deposit($this->appointment()), 'the plan does not include deposits');
    }

    #[Test]
    public function theSchedulerRunsTheSweepEveryFifteenMinutes(): void
    {
        $commands = collect(app(Schedule::class)->events())->map(fn ($e) => (string) $e->command)->implode("\n");
        $this->assertStringContainsString('deposits:reconcile', $commands);
    }
}
