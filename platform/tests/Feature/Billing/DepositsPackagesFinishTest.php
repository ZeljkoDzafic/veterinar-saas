<?php

namespace Tests\Feature\Billing;

use App\Domain\Billing\CreditNoteRecorder;
use App\Domain\Billing\Deposits\DepositService;
use App\Domain\Billing\DepositsPackagesReport;
use App\Domain\Billing\Packages\PackageService;
use App\Filament\Practice\Pages\DepositsPackagesReportPage;
use App\Models\Appointment;
use App\Models\AppointmentDeposit;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\OwnerPackage;
use App\Models\OwnerPackageRedemption;
use App\Models\Service;
use App\Models\ServicePackage;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\TenderFixtures;
use Tests\TestCase;

/** E-02 completion: automatic package use at booking, credit note drafts as a state record, the report. */
class DepositsPackagesFinishTest extends TestCase
{
    use TenderFixtures;

    private Organization $org;

    private Owner $owner;

    private Service $service;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        config(['deposits.enabled' => true]);
        $this->org = $this->makeOrg('E02 dovršetak');
        $this->owner = $this->makeOwner($this->org, 'e02@example.test');
        $this->service = Service::forceCreate(['organization_id' => $this->org->id, 'name' => 'Pregled', 'type' => 'consultation', 'booking_mode' => 'direct', 'duration_minutes' => 30, 'deposit_mode' => 'fixed', 'deposit_value' => 20, 'deposit_refund_hours' => 24]);
        $this->staff = $this->makeUser('e02-osoblje@example.test');
    }

    private function appointment(string $status = 'requested', string $startsIn = '+5 days'): Appointment
    {
        $animal = $this->makeAnimal($this->org, $this->owner);
        $start = Carbon::parse($startsIn);

        return Appointment::forceCreate([
            'organization_id' => $this->org->id, 'service_id' => $this->service->id, 'animal_id' => $animal->id, 'owner_id' => $this->owner->id,
            'status' => $status, 'booking_mode' => 'direct', 'starts_at' => $start, 'ends_at' => $start->copy()->addMinutes(30), 'duration_minutes' => 30,
        ]);
    }

    private function activePackage(int $sessions = 2): OwnerPackage
    {
        $catalog = ServicePackage::forceCreate(['organization_id' => $this->org->id, 'name' => 'Paket', 'service_ids' => [$this->service->id], 'sessions' => $sessions, 'price' => 40, 'currency' => 'BAM', 'validity_days' => 60, 'refundable' => true, 'is_active' => true]);
        $purchase = app(PackageService::class)->sell($this->owner, $catalog, null);

        return app(PackageService::class)->confirmPayment($purchase, 'cash', $this->staff);
    }

    #[Test]
    public function bookingUsesASessionOfACoveringPackageAndAsksNoDepositAndCancellingReturnsIt(): void
    {
        $package = $this->activePackage();
        $appointment = $this->appointment();

        $this->assertSame(1, $package->refresh()->sessions_used);
        $this->assertSame(1, OwnerPackageRedemption::query()->where('appointment_id', $appointment->id)->count());
        $this->assertNull(AppointmentDeposit::query()->where('appointment_id', $appointment->id)->first(), 'prepaid session: no deposit');

        $appointment->forceFill(['status' => 'cancelled', 'cancelled_at' => now()])->save();
        $this->assertSame(0, $package->refresh()->sessions_used, 'a cancelled appointment returns the session');
    }

    #[Test]
    public function withoutACoveringPackageOrWithTheSwitchOffTheDepositIsRequiredAsBefore(): void
    {
        $this->assertNotNull(AppointmentDeposit::query()->where('appointment_id', $this->appointment()->id)->first(), 'no package: deposit');

        $package = $this->activePackage();
        config(['deposits.package.auto_redeem' => false]);
        $second = $this->appointment('requested', '+6 days');
        $this->assertSame(0, $package->refresh()->sessions_used, 'switch off: nothing is redeemed by itself');
        $this->assertNotNull(AppointmentDeposit::query()->where('appointment_id', $second->id)->first());
    }

    #[Test]
    public function anExhaustedPackageFallsThroughToTheDepositAndTheFlagOffDoesNothingAtAll(): void
    {
        $package = $this->activePackage(1);
        $this->appointment(); // uses the only session
        $this->assertSame('exhausted', $package->refresh()->status);
        $this->assertNotNull(AppointmentDeposit::query()->where('appointment_id', $this->appointment('requested', '+7 days')->id)->first());

        config(['deposits.enabled' => false]);
        $before = OwnerPackageRedemption::query()->count();
        $this->appointment('requested', '+8 days');
        $this->assertSame($before, OwnerPackageRedemption::query()->count());
    }

    #[Test]
    public function aRefundedDepositLeavesOneDraftCreditNoteAsAStateRecordAndNothingIsIssuedOrFiscalised(): void
    {
        $appointment = $this->appointment();
        $deposit = AppointmentDeposit::query()->where('appointment_id', $appointment->id)->firstOrFail();
        $service = app(DepositService::class);
        $service->markPaid($deposit, 'cash', null, null);
        $refund = $service->refund($deposit->refresh(), 'manual', null);
        $this->assertSame('refund_pending', $refund->status);
        $this->assertSame(0, Invoice::query()->where('type', 'credit_note')->count(), 'nothing until the refund is confirmed');

        $service->confirmManualRefund($refund->refresh(), null);
        $note = Invoice::query()->where('type', 'credit_note')->sole();
        $this->assertSame('draft', $note->status);
        $this->assertSame('20.00', number_format((float) $note->total, 2, '.', ''));
        $this->assertSame('KN-DEP-'.$deposit->id, $note->invoice_number);
        $this->assertNull($note->fiscal_number);
        $this->assertTrue($note->notes['state_record_only']);
        $this->assertSame(1, DB::table('audit_logs')->where('event_type', 'deposit.credit_note_drafted')->count());

        // idempotent
        app(CreditNoteRecorder::class)->forDeposit($deposit->refresh());
        $this->assertSame(1, Invoice::query()->where('type', 'credit_note')->count());
    }

    #[Test]
    public function aRefundedPackageLeavesADraftCreditNoteAndTheSwitchTurnsItOff(): void
    {
        $package = $this->activePackage(4);
        $refunded = app(PackageService::class)->refund($package, null);
        $note = Invoice::query()->where('type', 'credit_note')->sole();
        $this->assertSame('KN-PAK-'.$refunded->id, $note->invoice_number);
        $this->assertSame(number_format((float) $refunded->refund_amount, 2, '.', ''), number_format((float) $note->total, 2, '.', ''));

        config(['deposits.refund.credit_note_draft' => false]);
        $other = $this->activePackage(2);
        app(PackageService::class)->refund($other, null);
        $this->assertSame(1, Invoice::query()->where('type', 'credit_note')->count());
    }

    #[Test]
    public function theReportCountsByStatusAndCurrencyWithoutNamesAndFollowsTheFlagAndRole(): void
    {
        $paid = AppointmentDeposit::query()->where('appointment_id', $this->appointment()->id)->firstOrFail();
        app(DepositService::class)->markPaid($paid, 'cash', null, null);
        $this->appointment('requested', '+9 days');
        $this->activePackage(3); // bought after the bookings, so nothing was redeemed automatically

        $summary = app(DepositsPackagesReport::class)->summary(CarbonImmutable::now()->subDay(), CarbonImmutable::now()->addDay());
        $byStatus = collect($summary['deposits'])->keyBy('status');
        $this->assertSame(1, $byStatus['paid']['count']);
        $this->assertSame('20.00', $byStatus['paid']['amount']);
        $this->assertSame(1, $byStatus['pending']['count']);
        $this->assertSame(1, $summary['deposits_open']['pending'] ?? 0);
        $this->assertSame('active', $summary['packages'][0]['status']);
        $this->assertSame('40.00', $summary['packages'][0]['paid']);
        $this->assertSame(['used' => 0, 'left' => 3], $summary['package_sessions']);

        $admin = $this->memberOf($this->org, 'org_admin');
        $this->actAsMember($admin, $this->org);
        $this->assertTrue(DepositsPackagesReportPage::canAccess());
        Livewire::test(DepositsPackagesReportPage::class)->assertSee(__('deposits.report.title'))->assertSee('40.00 BAM')->assertDontSee('e02@example.test');

        config(['deposits.enabled' => false]);
        $this->assertFalse(DepositsPackagesReportPage::canAccess(), 'flag off');
        config(['deposits.enabled' => true]);

        $vet = $this->memberOf($this->org, 'veterinarian');
        $this->actAsMember($vet, $this->org);
        $this->assertSame($vet->id, auth()->id());
        $this->assertFalse(DepositsPackagesReportPage::canAccess(), 'a vet has no payment rights');
    }
}
