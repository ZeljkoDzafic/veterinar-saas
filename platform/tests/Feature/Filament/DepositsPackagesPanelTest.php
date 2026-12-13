<?php

namespace Tests\Feature\Filament;

use App\Filament\Practice\Resources\AppointmentDeposits\AppointmentDepositResource;
use App\Filament\Practice\Resources\AppointmentDeposits\Pages\ListAppointmentDeposits;
use App\Filament\Practice\Resources\OwnerPackages\OwnerPackageResource;
use App\Filament\Practice\Resources\OwnerPackages\Pages\ListOwnerPackages;
use App\Filament\Practice\Resources\ServicePackages\ServicePackageResource;
use App\Filament\Practice\Resources\Services\Pages\CreateService;
use App\Models\Appointment;
use App\Models\AppointmentDeposit;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\OwnerPackage;
use App\Models\Service;
use App\Models\ServicePackage;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\TenderFixtures;
use Tests\TestCase;

/** E-02 UI: resursi postoje samo uz uključenu funkciju i ulogu za naplatu; stanje mijenja servis. */
class DepositsPackagesPanelTest extends TestCase
{
    use TenderFixtures;

    private Organization $org;

    private Owner $owner;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = $this->makeOrg('Panel depoziti');
        $this->owner = $this->makeOwner($this->org, 'panel-dep@example.test');
        $this->service = Service::forceCreate(['organization_id' => $this->org->id, 'name' => 'Zahvat', 'type' => 'surgery', 'booking_mode' => 'direct', 'duration_minutes' => 30, 'deposit_mode' => 'fixed', 'deposit_value' => 20]);
    }

    #[Test]
    public function theResourcesAreHiddenWhileTheFlagIsOffAndForRolesWithoutBillingRights(): void
    {
        $admin = $this->memberOf($this->org, 'org_admin');
        $vet = $this->memberOf($this->org, 'veterinarian');

        $this->actAsMember($admin, $this->org);
        $this->assertFalse(AppointmentDepositResource::canViewAny(), 'flag off');
        $this->assertFalse(OwnerPackageResource::shouldRegisterNavigation());

        config(['deposits.enabled' => true]);
        $this->assertTrue(AppointmentDepositResource::canViewAny());
        $this->assertTrue(OwnerPackageResource::canViewAny());
        $this->assertTrue(ServicePackageResource::canCreate());
        $this->assertFalse(AppointmentDepositResource::canCreate());
        $this->assertFalse(AppointmentDepositResource::canDelete(new AppointmentDeposit));

        $this->actAsMember($vet, $this->org);
        $this->assertFalse(AppointmentDepositResource::canViewAny(), 'a vet has no payment rights');
    }

    #[Test]
    public function receptionRecordsAPaymentFromTheDepositListAndTheServiceMovesTheState(): void
    {
        config(['deposits.enabled' => true]);
        $reception = $this->memberOf($this->org, 'reception');
        $this->actAsMember($reception, $this->org);
        $animal = $this->makeAnimal($this->org, $this->owner);
        $appointment = Appointment::forceCreate([
            'organization_id' => $this->org->id, 'service_id' => $this->service->id, 'animal_id' => $animal->id, 'owner_id' => $this->owner->id,
            'status' => 'requested', 'booking_mode' => 'direct', 'starts_at' => Carbon::parse('+3 days'), 'ends_at' => Carbon::parse('+3 days 30 minutes'), 'duration_minutes' => 30,
        ]);
        $deposit = AppointmentDeposit::query()->where('appointment_id', $appointment->id)->firstOrFail();

        Livewire::test(ListAppointmentDeposits::class)
            ->assertCanSeeTableRecords([$deposit])
            ->callAction(TestAction::make('markPaid')->table($deposit), ['method' => 'cash', 'reference' => 'RC-1'])
            ->assertNotified();

        $this->assertSame('paid', $deposit->refresh()->status);
        $this->assertSame('cash', $deposit->payment_method);
    }

    #[Test]
    public function aPackageIsSoldFromTheListAndPaymentIsConfirmed(): void
    {
        config(['deposits.enabled' => true]);
        $admin = $this->memberOf($this->org, 'org_admin');
        $this->actAsMember($admin, $this->org);
        $package = ServicePackage::forceCreate(['organization_id' => $this->org->id, 'name' => 'Paket 3', 'service_ids' => [$this->service->id], 'sessions' => 3, 'price' => 60, 'currency' => 'BAM', 'is_active' => true]);

        Livewire::test(ListOwnerPackages::class)
            ->callAction('sell', ['owner_id' => $this->owner->id, 'package_id' => $package->id])
            ->assertNotified();

        $purchase = OwnerPackage::query()->firstOrFail();
        $this->assertSame('pending_payment', $purchase->status);

        Livewire::test(ListOwnerPackages::class)
            ->callAction(TestAction::make('confirmPayment')->table($purchase), ['method' => 'cash'])
            ->assertNotified();
        $this->assertSame('active', $purchase->refresh()->status);
    }

    #[Test]
    public function theServiceFormShowsTheDepositRuleOnlyWithTheFlagAndSavesIt(): void
    {
        $admin = $this->memberOf($this->org, 'org_admin');
        $this->actAsMember($admin, $this->org);

        Livewire::test(CreateService::class)
            ->assertDontSee(__('deposits.rule.section'));

        config(['deposits.enabled' => true]);
        Livewire::test(CreateService::class)
            ->assertSee(__('deposits.rule.section'))
            ->fillForm(['name' => 'Kastracija', 'type' => 'surgery', 'booking_mode' => 'direct', 'duration_minutes' => 45, 'deposit_mode' => 'percent', 'deposit_value' => 25, 'deposit_due_hours' => 24, 'deposit_refund_hours' => 48])
            ->call('create')
            ->assertHasNoFormErrors();

        $saved = Service::query()->where('name', 'Kastracija')->firstOrFail();
        $this->assertSame('percent', $saved->deposit_mode);
        $this->assertSame('25.00', $saved->deposit_value);
        $this->assertTrue($saved->deposit_forfeit_on_no_show);
    }
}
