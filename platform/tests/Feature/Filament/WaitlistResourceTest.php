<?php

namespace Tests\Feature\Filament;

use App\Filament\Practice\Resources\Waitlists\Pages\ListWaitlists;
use App\Filament\Practice\Resources\Waitlists\WaitlistResource;
use App\Models\Organization;
use App\Models\Service;
use App\Models\Waitlist;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\TenderFixtures;
use Tests\TestCase;

/** D-03: the waiting list for staff (who waits, who was offered a slot), isolated per practice. */
class WaitlistResourceTest extends TestCase
{
    use TenderFixtures;

    private Organization $org;

    private function entry(Organization $org, string $name, string $status = 'waiting'): Waitlist
    {
        $owner = $this->makeOwner($org, strtolower($name).'@example.test', $name);
        $animal = $this->makeAnimal($org, $owner, 'Pas '.$name);
        $service = Service::query()->withoutGlobalScopes()->firstOrCreate(['organization_id' => $org->id, 'name' => 'Pregled'], ['type' => 'consultation', 'booking_mode' => 'direct', 'duration_minutes' => 30]);

        return Waitlist::forceCreate(['organization_id' => $org->id, 'animal_id' => $animal->id, 'owner_id' => $owner->id, 'service_id' => $service->id, 'preferred_date_from' => now()->addDay()->toDateString(), 'urgency' => 'soon', 'status' => $status]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = $this->makeOrg('Lista cekanja');
        $this->actAsMember($this->memberOf($this->org, 'reception'), $this->org);
    }

    #[Test]
    public function staffSeeOnlyTheirPracticesWaitingEntriesAndFilterByState(): void
    {
        $waiting = $this->entry($this->org, 'Prva');
        $offered = $this->entry($this->org, 'Druga', 'notified');
        $foreign = $this->entry($this->makeOrg('Tudja'), 'Treca');

        Livewire::test(ListWaitlists::class)
            ->assertCanSeeTableRecords([$waiting])
            ->assertCanNotSeeTableRecords([$offered, $foreign])
            ->filterTable('status', 'notified')
            ->assertCanSeeTableRecords([$offered])
            ->assertCanNotSeeTableRecords([$waiting, $foreign])
            ->searchTable('Druga')->assertCanSeeTableRecords([$offered]);
    }

    #[Test]
    public function staffCanRemoveOrMarkAnEntryAndItIsAuditedAndFinishedEntriesOfferNoAction(): void
    {
        $remove = $this->entry($this->org, 'Skini');
        $book = $this->entry($this->org, 'Zakazi');
        $done = $this->entry($this->org, 'Gotova', 'booked');

        Livewire::test(ListWaitlists::class)
            ->callAction(TestAction::make('remove')->table($remove))->assertNotified(__('waitlist.saved'))
            ->callAction(TestAction::make('markBooked')->table($book));
        $this->assertSame('cancelled', $remove->refresh()->status);
        $this->assertSame('booked', $book->refresh()->status);
        $this->assertNotNull($book->booked_at);
        $this->assertSame(2, DB::table('audit_logs')->whereIn('event_type', ['waitlist.cancelled_by_staff', 'waitlist.booked_by_staff'])->count());

        Livewire::test(ListWaitlists::class)->filterTable('status', 'booked')->assertActionHidden(TestAction::make('remove')->table($done));
    }

    #[Test]
    public function theResourceIsReadOnlyAndClosedToRolesWithoutBookingRights(): void
    {
        $this->assertTrue(WaitlistResource::canViewAny());
        $this->assertFalse(WaitlistResource::canCreate());
        $this->assertFalse(WaitlistResource::canDelete(new Waitlist));
        $this->actAsMember($this->memberOf($this->org, null), $this->org);
        $this->assertFalse(WaitlistResource::canViewAny());
    }
}
