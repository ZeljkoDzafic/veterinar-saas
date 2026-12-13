<?php

namespace Tests\Feature\Filament;

use App\Filament\Practice\Resources\LostPetReportResource;
use App\Filament\Practice\Resources\LostPetReportResource\Pages\ListLostPetReports;
use App\Models\Animal;
use App\Models\LostPetReport;
use App\Models\Organization;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\TenderFixtures;
use Tests\TestCase;

/** TB-12: staff see their own practice's lost pet reports, search by microchip or report reference, and close a report. */
class LostPetReportResourceTest extends TestCase
{
    use TenderFixtures;

    private Organization $org;

    private function report(Organization $org, string $name, ?string $chip, string $status = 'active'): LostPetReport
    {
        $owner = $this->makeOwner($org, Str::slug($name).'@example.test', 'Vlasnik '.$name);
        $animal = $this->makeAnimal($org, $owner, $name);
        if ($chip !== null) {
            $animal->forceFill(['microchip' => $chip])->save();
        }

        return LostPetReport::forceCreate(['organization_id' => $org->id, 'owner_id' => $owner->id, 'animal_id' => $animal->id, 'public_id' => (string) Str::uuid(), 'status' => $status, 'last_seen_area' => 'Centar']);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = $this->makeOrg('Izgubljeni osoblje');
        $this->actAsMember($this->memberOf($this->org, 'reception'), $this->org);
    }

    #[Test]
    public function staffSeeOnlyTheirOwnPracticesActiveReportsAndSearchByChipOrReference(): void
    {
        $mine = $this->report($this->org, 'Reks', '977200000012345');
        $other = $this->report($this->org, 'Maza', '977200000099999');
        $closed = $this->report($this->org, 'Stari', null, 'found');
        $foreign = $this->report($this->makeOrg('Tudja ambulanta'), 'Tudji', '977200000012345');

        $list = Livewire::test(ListLostPetReports::class)
            ->assertCanSeeTableRecords([$mine, $other])
            ->assertCanNotSeeTableRecords([$closed, $foreign]);

        $list->searchTable('977 200 000 012345')->assertCanSeeTableRecords([$mine])->assertCanNotSeeTableRecords([$other, $foreign]);
        $list->searchTable($other->public_id)->assertCanSeeTableRecords([$other])->assertCanNotSeeTableRecords([$mine]);
        $list->searchTable('Maz')->assertCanSeeTableRecords([$other])->assertCanNotSeeTableRecords([$mine]);
        $list->searchTable('')->filterTable('status', 'found')->assertCanSeeTableRecords([$closed])->assertCanNotSeeTableRecords([$mine]);
    }

    #[Test]
    public function staffCanCloseAReportAndItIsAuditedAndAFinishedReportOffersNoAction(): void
    {
        $report = $this->report($this->org, 'Reks', '977200000012345');
        $done = $this->report($this->org, 'Gotov', null, 'closed');

        Livewire::test(ListLostPetReports::class)
            ->filterTable('status', 'closed')
            ->assertActionHidden(TestAction::make('markFound')->table($done));

        Livewire::test(ListLostPetReports::class)
            ->callAction(TestAction::make('markFound')->table($report))
            ->assertNotified(__('lost_pets.closed'));

        $report->refresh();
        $this->assertSame('found', $report->status);
        $this->assertNotNull($report->resolved_at);
        $this->assertSame(1, DB::table('audit_logs')->where('event_type', 'lost_pet.resolved_by_staff')->count());
    }

    #[Test]
    public function theResourceIsClosedToRolesWithoutBookingRightsAndReadOnly(): void
    {
        $this->assertTrue(LostPetReportResource::canViewAny());
        $this->assertFalse(LostPetReportResource::canCreate());
        $this->assertFalse(LostPetReportResource::canDelete(new LostPetReport));
        $this->actAsMember($this->memberOf($this->org, null), $this->org);
        $this->assertFalse(LostPetReportResource::canViewAny());
    }
}
