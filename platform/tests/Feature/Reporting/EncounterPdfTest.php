<?php

namespace Tests\Feature\Reporting;

use App\Domain\Reporting\Pdf\EncounterReport;
use App\Filament\Practice\Resources\EncounterResource\Pages\ViewEncounter;
use App\Models\ClinicalRecord;
use App\Models\Encounter;
use App\Models\Medication;
use App\Models\Organization;
use App\Services\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\TenderFixtures;
use Tests\TestCase;

class EncounterPdfTest extends TestCase
{
    use TenderFixtures, UsesRlsRole;

    private Organization $org;

    private Encounter $encounter;

    private $vet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = $this->makeOrg('Ambulanta Test');
        $this->vet = $this->memberOf($this->org, 'vet');
        $this->actAsMember($this->vet, $this->org);

        $owner = $this->makeOwner($this->org, 'vlasnik@example.test', 'Ana');
        $animal = $this->makeAnimal($this->org, $owner, 'Reks');
        $this->encounter = Encounter::forceCreate([
            'organization_id' => $this->org->id, 'animal_id' => $animal->id, 'owner_id' => $owner->id,
            'type' => 'consultation', 'status' => 'completed', 'started_at' => now()->subHour(), 'ended_at' => now(),
            'chief_complaint' => 'Šepa na prednju lijevu', 'history' => 'Od jučer',
        ]);
    }

    private function record(string $status, string $assessment, int $version = 1): ClinicalRecord
    {
        return ClinicalRecord::forceCreate([
            'organization_id' => $this->org->id, 'encounter_id' => $this->encounter->id, 'animal_id' => $this->encounter->animal_id,
            'author_id' => $this->vet->id, 'record_type' => 'soap', 'status' => $status, 'subjective' => 'S tekst',
            'objective' => 'O tekst', 'assessment' => $assessment, 'plan' => 'P tekst', 'version' => $version,
            'signed_at' => $status === 'draft' ? null : now(),
        ]);
    }

    #[Test]
    public function theReportCarriesSignedRecordsMedicationAndAppliedBatchesButNotDrafts(): void
    {
        $this->record('signed', 'Uganuće');
        $this->record('draft', 'NACRT-NE-U-PDF', 2);
        Medication::forceCreate([
            'organization_id' => $this->org->id, 'animal_id' => $this->encounter->animal_id, 'encounter_id' => $this->encounter->id,
            'prescriber_id' => $this->vet->id, 'name' => 'Meloksikam', 'route' => 'PO', 'dose_amount' => 1.5, 'dose_unit' => 'ml',
            'frequency' => 'SID', 'started_at' => now()->toDateString(), 'batch_number' => 'LOT-77',
        ]);
        $item = $this->makeItem($this->org);
        app(InventoryService::class)->receiveStock((string) $this->org->id, (string) $item->id, 10, 'LOT-99', now()->addYear()->toDateString());
        app(InventoryService::class)->dispenseStock((string) $this->org->id, (string) $item->id, 2, null, (string) $this->encounter->animal_id, (string) $this->encounter->id);

        $data = app(EncounterReport::class)->data($this->encounter);

        $this->assertSame('Ambulanta Test', $data['organization']['name']);
        $this->assertSame(['Uganuće'], array_column($data['records'], 'assessment'));
        $this->assertSame('Meloksikam', $data['medications'][0]['name']);
        $this->assertSame('LOT-99', $data['applied'][0]['batch_number']);
        $this->assertSame(2.0, $data['applied'][0]['quantity']);
        $this->assertSame('Reks', $data['animal']['name']);
    }

    #[Test]
    public function theRenderedPdfIsAPdfAndLeavesTheDraftOut(): void
    {
        $this->record('signed', 'Uganuće');
        $this->record('draft', 'NACRT-NE-U-PDF', 2);

        $data = app(EncounterReport::class)->data($this->encounter);
        $html = view('pdf.encounter-report', ['d' => $data])->render();

        $this->assertStringContainsString('Uganuće', $html);
        $this->assertStringContainsString('Izvještaj o pregledu', $html);
        $this->assertStringNotContainsString('NACRT-NE-U-PDF', $html);
        $this->assertStringStartsWith('%PDF', app(EncounterReport::class)->render($this->encounter));
    }

    #[Test]
    public function exportRightsFollowTheClinicalRoles(): void
    {
        $this->assertTrue(Gate::forUser($this->vet)->allows('encounter.export', $this->encounter));
        $this->assertFalse(Gate::forUser($this->memberOf($this->org, 'reception'))->allows('encounter.export', $this->encounter));
        $this->assertFalse(Gate::forUser($this->memberOf($this->org, 'central_warehouse'))->allows('encounter.export', $this->encounter));
    }

    #[Test]
    public function theViewPageActionDownloadsThePdfAndAuditsIt(): void
    {
        $this->record('signed', 'Uganuće');

        Livewire::test(ViewEncounter::class, ['record' => $this->encounter->getKey()])
            ->assertActionVisible('pdf')
            ->callAction('pdf')
            ->assertFileDownloaded('pregled-'.$this->encounter->id.'.pdf');

        $this->assertSame(1, DB::table('audit_logs')->where('event_type', 'encounter.pdf_exported')->where('entity_id', $this->encounter->id)->count());
    }

    #[Test]
    public function anotherOrganizationsEncounterIsNotExportable(): void
    {
        $other = $this->makeOrg('Druga');
        $this->actAsMember($this->memberOf($other, 'vet'), $other);

        $this->assertNull(Encounter::query()->find($this->encounter->id), 'tenant scope hides the other organization encounter');

        // the export gate needs a role in the encounter's own organization: a vet of the OTHER one is refused
        $outsiderVet = $this->memberOf($other, 'vet');
        $this->assertFalse(Gate::forUser($outsiderVet)->allows('encounter.export', $this->encounter));

        // and RLS hides the row from the runtime role in the other tenant's context
        $this->actAsAppRole();
        $this->setDbContext($other->id);
        $this->assertSame(0, DB::table('encounters')->where('id', $this->encounter->id)->count());
    }
}
