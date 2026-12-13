<?php

namespace Tests\Feature\Billing;

use App\Domain\Billing\Packages\PackageException;
use App\Domain\Billing\Packages\PackageService;
use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\OwnerPackage;
use App\Models\OwnerPackageRedemption;
use App\Models\Service;
use App\Models\ServicePackage;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/** E-02 / ADR-0021: prepaid paketi usluga (kupovina, uplata, stanje, iskorištavanje po terminu, istek, povrat). */
class PackagesTest extends TestCase
{
    use PortFixtures;

    private Organization $org;

    private Owner $owner;

    private Service $vaccine;

    private Service $exam;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        config(['deposits.enabled' => true, 'deposits.package.auto_redeem' => false]); // manual redemption is under test here; auto redemption: DepositsPackagesFinishTest
        $this->org = $this->makeOrg('Paketi ordinacija');
        $this->owner = $this->makeOwner($this->org, 'paket@example.test');
        $this->vaccine = Service::forceCreate(['organization_id' => $this->org->id, 'name' => 'Vakcinacija', 'type' => 'vaccination', 'booking_mode' => 'direct', 'duration_minutes' => 15]);
        $this->exam = Service::forceCreate(['organization_id' => $this->org->id, 'name' => 'Pregled', 'type' => 'consultation', 'booking_mode' => 'direct', 'duration_minutes' => 20]);
        $this->staff = $this->makeUser('paket-osoblje@example.test');
    }

    private function package(array $overrides = []): ServicePackage
    {
        return ServicePackage::forceCreate($overrides + [
            'organization_id' => $this->org->id, 'name' => '5 pregleda', 'service_ids' => [$this->exam->id], 'sessions' => 5,
            'price' => 100, 'currency' => 'BAM', 'validity_days' => 30, 'refundable' => true, 'is_active' => true,
        ]);
    }

    private function svc(): PackageService
    {
        return app(PackageService::class);
    }

    private function active(array $packageOverrides = []): OwnerPackage
    {
        $purchase = $this->svc()->sell($this->owner, $this->package($packageOverrides), $this->staff->id);

        return $this->svc()->confirmPayment($purchase, 'cash', $this->staff);
    }

    private function appointment(?Service $service = null, string $status = 'confirmed'): Appointment
    {
        $animal = $this->makeAnimal($this->org, $this->owner);

        return Appointment::forceCreate([
            'organization_id' => $this->org->id, 'service_id' => ($service ?? $this->exam)->id, 'animal_id' => $animal->id, 'owner_id' => $this->owner->id,
            'status' => $status, 'booking_mode' => 'direct', 'starts_at' => Carbon::parse('+2 days'), 'ends_at' => Carbon::parse('+2 days 20 minutes'), 'duration_minutes' => 20,
        ]);
    }

    #[Test]
    public function withTheFlagOffNothingCanBeSold(): void
    {
        config(['deposits.enabled' => false]);
        $this->expectException(PackageException::class);
        $this->svc()->sell($this->owner, $this->package(), $this->staff->id);
    }

    #[Test]
    public function aSaleMakesAPendingPackageAndADraftInvoiceWithOneLineAndNoPriceInCode(): void
    {
        $purchase = $this->svc()->sell($this->owner, $this->package(['vat_rate' => null]), $this->staff->id);

        $this->assertSame('pending_payment', $purchase->status);
        $this->assertSame(0, $purchase->sessions_used);
        $this->assertSame(5, $purchase->sessions_total);
        $invoice = Invoice::query()->withoutGlobalScopes()->findOrFail($purchase->invoice_id);
        $this->assertSame('draft', $invoice->status);
        $this->assertSame($this->owner->id, $invoice->owner_id);
        $this->assertSame('100.00', $invoice->total);
        $this->assertSame('0.00', $invoice->vat_amount, 'no VAT is invented when the package has no VAT rate');
        $this->assertCount(1, $invoice->line_items);
        $this->assertSame('package', $invoice->line_items[0]['type']);
        $this->assertNull($invoice->fiscal_number);
        $this->assertSame(0, DB::table('fiscalization_log')->count());
        $this->assertSame(1, DB::table('audit_logs')->where('event_type', 'package.sold')->count());
    }

    #[Test]
    public function aPackageWithoutAPriceOrInactiveOrFromAnotherPracticeCannotBeSold(): void
    {
        foreach ([['price' => null], ['is_active' => false]] as $overrides) {
            try {
                $this->svc()->sell($this->owner, $this->package($overrides), $this->staff->id);
                $this->fail('must be refused');
            } catch (PackageException $e) {
                $this->assertContains($e->reason, ['no_price', 'not_sellable']);
            }
        }

        $other = $this->makeOrg('Druga');
        $foreign = $this->makeOwner($other, 'tudj@example.test');
        $this->expectException(PackageException::class);
        $this->svc()->sell($foreign, $this->package(), $this->staff->id);
    }

    #[Test]
    public function confirmingPaymentIssuesTheInvoiceRecordsThePaymentAndActivatesWithAnExpiry(): void
    {
        $purchase = $this->svc()->sell($this->owner, $this->package(['validity_days' => 30]), $this->staff->id);
        $active = $this->svc()->confirmPayment($purchase, 'bank_transfer', $this->staff);

        $this->assertSame('active', $active->status);
        $this->assertEqualsWithDelta(now()->addDays(30)->timestamp, $active->expires_at->timestamp, 5);
        $invoice = Invoice::query()->withoutGlobalScopes()->findOrFail($active->invoice_id);
        $this->assertSame('paid', $invoice->status);
        $this->assertSame('100.00', $invoice->paid_amount);
        $this->assertSame('bank_transfer', DB::table('payments')->where('invoice_id', $invoice->id)->value('method'));

        $this->expectException(PackageException::class);
        $this->svc()->confirmPayment($active, 'cash', $this->staff); // not pending any more
    }

    #[Test]
    public function oneSessionPerAppointmentIsRedeemedForCoveredServicesOnly(): void
    {
        $purchase = $this->active();
        $appointment = $this->appointment();

        $this->assertSame([$purchase->id], array_map(fn ($p) => $p->id, $this->svc()->usableFor($this->owner, $this->exam->id)));
        $this->assertSame([], $this->svc()->usableFor($this->owner, $this->vaccine->id));

        $this->svc()->redeem($purchase, $appointment, $this->staff->id);
        $this->assertSame(1, $purchase->refresh()->sessions_used);
        $this->assertSame(4, $purchase->sessionsLeft());

        try {
            $this->svc()->redeem($purchase, $appointment, $this->staff->id);
            $this->fail('the same appointment cannot spend two sessions');
        } catch (PackageException $e) {
            $this->assertSame('already_redeemed', $e->reason);
        }
        $this->assertSame(1, $purchase->refresh()->sessions_used);

        try {
            $this->svc()->redeem($purchase, $this->appointment($this->vaccine), $this->staff->id);
            $this->fail('uncovered service');
        } catch (PackageException $e) {
            $this->assertSame('service_not_covered', $e->reason);
        }
    }

    #[Test]
    public function aPackageOfAnotherOwnerCannotBeUsed(): void
    {
        $purchase = $this->active();
        $other = $this->makeOwner($this->org, 'drugi-vlasnik@example.test');
        $animal = $this->makeAnimal($this->org, $other, 'Tuđi');
        $appointment = Appointment::forceCreate([
            'organization_id' => $this->org->id, 'service_id' => $this->exam->id, 'animal_id' => $animal->id, 'owner_id' => $other->id,
            'status' => 'confirmed', 'booking_mode' => 'direct', 'starts_at' => Carbon::parse('+2 days'), 'ends_at' => Carbon::parse('+2 days 20 minutes'), 'duration_minutes' => 20,
        ]);

        try {
            $this->svc()->redeem($purchase, $appointment);
            $this->fail('must be refused');
        } catch (PackageException $e) {
            $this->assertSame('owner_mismatch', $e->reason);
        }
        $this->assertSame(0, $purchase->refresh()->sessions_used);
    }

    #[Test]
    public function theBalanceNeverGoesBelowZeroAndThePackageBecomesExhausted(): void
    {
        $purchase = $this->active(['sessions' => 2]);
        $this->svc()->redeem($purchase, $this->appointment());
        $this->svc()->redeem($purchase, $this->appointment());

        $this->assertSame('exhausted', $purchase->refresh()->status);
        try {
            $this->svc()->redeem($purchase, $this->appointment());
            $this->fail('exhausted');
        } catch (PackageException $e) {
            $this->assertSame('exhausted', $e->reason);
        }
        $this->assertSame(2, $purchase->refresh()->sessions_used);
        $this->assertSame([], $this->svc()->usableFor($this->owner, $this->exam->id));
    }

    #[Test]
    public function anExpiredPackageCannotBeUsedAndTheSweepMarksItExpired(): void
    {
        $purchase = $this->active();
        $purchase->forceFill(['expires_at' => now()->subMinute()])->save();

        try {
            $this->svc()->redeem($purchase, $this->appointment());
            $this->fail('expired');
        } catch (PackageException $e) {
            $this->assertSame('expired', $e->reason);
        }
        $this->artisan('deposits:reconcile')->assertSuccessful();
        $this->assertSame('expired', $purchase->refresh()->status);
        $this->assertSame([], $this->svc()->usableFor($this->owner, $this->exam->id));
    }

    #[Test]
    public function cancellingTheAppointmentReturnsTheSessionButANoShowKeepsItUsed(): void
    {
        $purchase = $this->active();
        $cancelled = $this->appointment();
        $noShow = $this->appointment();
        $this->svc()->redeem($purchase, $cancelled);
        $this->svc()->redeem($purchase, $noShow);
        $this->assertSame(2, $purchase->refresh()->sessions_used);

        $cancelled->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        $this->assertSame(1, $purchase->refresh()->sessions_used);
        $this->assertNotNull(OwnerPackageRedemption::query()->withoutGlobalScopes()->where('appointment_id', $cancelled->id)->value('reversed_at'));

        $noShow->update(['status' => 'no_show']);
        $this->assertSame(1, $purchase->refresh()->sessions_used, 'no-show consumes the session (config)');

        config(['deposits.package.no_show_consumes_session' => false]);
        $noShow->update(['status' => 'no_show', 'cancellation_reason' => 'x']); // status unchanged: no event
        $this->svc()->reconcileAppointment($noShow->refresh());
        $this->assertSame(0, $purchase->refresh()->sessions_used);
    }

    #[Test]
    public function aReturnedSessionReactivatesAnExhaustedPackage(): void
    {
        $purchase = $this->active(['sessions' => 1]);
        $a = $this->appointment();
        $this->svc()->redeem($purchase, $a);
        $this->assertSame('exhausted', $purchase->refresh()->status);

        $a->update(['status' => 'cancelled_by_vet', 'cancelled_at' => now()]);
        $this->assertSame('active', $purchase->refresh()->status);
        $this->assertSame(0, $purchase->sessions_used);
    }

    #[Test]
    public function refundIsProportionalToUnusedSessionsWithinTheWindowAndOtherwiseRefused(): void
    {
        $purchase = $this->active(['sessions' => 4, 'price' => 100]);
        $this->svc()->redeem($purchase, $this->appointment());
        $this->assertSame('75.00', $this->svc()->refundableAmount($purchase->refresh()));

        $refunded = $this->svc()->refund($purchase, $this->staff->id);
        $this->assertSame('refunded', $refunded->status);
        $this->assertSame('75.00', $refunded->refund_amount);
        $audit = DB::table('audit_logs')->where('event_type', 'package.refunded')->first();
        $this->assertSame(['manual' => true], array_intersect_key(json_decode((string) $audit->metadata, true), ['manual' => 1]));

        $late = $this->active(['name' => 'Kasni']);
        $late->forceFill(['purchased_at' => now()->subDays(20)])->save();
        $this->assertNull($this->svc()->refundableAmount($late->refresh()), 'window of 14 days (config) has passed');
        $this->expectException(PackageException::class);
        $this->svc()->refund($late);
    }

    #[Test]
    public function aNonRefundablePackageAndAnUsedUpPackageAreNotRefundable(): void
    {
        $nonRefundable = $this->active(['refundable' => false, 'name' => 'Bez povrata']);
        $this->assertNull($this->svc()->refundableAmount($nonRefundable));

        $short = $this->active(['sessions' => 1, 'name' => 'Jedan']);
        $this->svc()->redeem($short, $this->appointment());
        $this->assertNull($this->svc()->refundableAmount($short->refresh()));

        // a per-package window overrides the configured default
        $wide = $this->active(['refund_window_days' => 60, 'name' => 'Široki rok']);
        $wide->forceFill(['purchased_at' => now()->subDays(40)])->save();
        $this->assertSame('100.00', $this->svc()->refundableAmount($wide->refresh()));
    }

    #[Test]
    public function theDatabaseRefusesNegativeOrOverspentBalances(): void
    {
        $purchase = $this->active();
        $this->expectException(QueryException::class);
        DB::table('owner_packages')->where('id', $purchase->id)->update(['sessions_used' => 6]);
    }

    #[Test]
    public function everyStepIsAuditedWithoutPersonalData(): void
    {
        $purchase = $this->active();
        $this->svc()->redeem($purchase, $this->appointment());

        $events = DB::table('audit_logs')->where('event_type', 'like', 'package.%')->pluck('event_type')->all();
        $this->assertEqualsCanonicalizing(['package.sold', 'package.activated', 'package.redeemed'], $events);
        $dump = (string) json_encode(DB::table('audit_logs')->where('event_type', 'like', 'package.%')->pluck('metadata')->all());
        $this->assertStringNotContainsString('paket@example.test', $dump);
    }
}
