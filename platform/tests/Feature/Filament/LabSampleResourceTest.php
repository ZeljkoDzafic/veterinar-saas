<?php

namespace Tests\Feature\Filament;

use App\Filament\Practice\Resources\FarmResource\Pages\EditFarm;
use App\Filament\Practice\Resources\FarmResource\RelationManagers\HealthEventsRelationManager;
use App\Filament\Practice\Resources\FarmResource\RelationManagers\HerdAnimalsRelationManager;
use App\Filament\Practice\Resources\FarmResource\RelationManagers\ReproductiveEventsRelationManager;
use App\Filament\Practice\Resources\LabSampleResource\Pages\CreateLabSample;
use App\Filament\Practice\Resources\LabSampleResource\Pages\ListLabSamples;
use App\Models\Farm;
use App\Models\HerdAnimal;
use App\Models\LabSample;
use App\Models\Notification;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/** The veterinarian side of 005: staff enter samples, herd animals and events for their own practice only. */
class LabSampleResourceTest extends TestCase
{
    use PortFixtures;

    private Organization $org;

    private Organization $orgB;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = $this->makeOrg('A');
        $this->orgB = $this->makeOrg('B');
        $this->staff = $this->makeUser('vet@example.test');
        DB::table('user_organizations')->insert(['user_id' => $this->staff->id, 'organization_id' => $this->org->id, 'is_default' => true, 'joined_at' => now()]);

        $this->actingAs($this->staff);
        Filament::setCurrentPanel(Filament::getPanel('practice'));
        app(TenantContext::class)->setTenant($this->org);
    }

    #[Test]
    public function staffCreateASampleForTheirPracticeAndReleaseItToTheOwner(): void
    {
        $owner = $this->makeOwner($this->org, 'o@example.test');
        $farm = Farm::forceCreate(['organization_id' => $this->org->id, 'owner_id' => $owner->id, 'name' => 'Farma', 'is_active' => true]);

        Livewire::test(CreateLabSample::class)
            ->fillForm([
                'owner_id' => $owner->id, 'farm_id' => $farm->id, 'sample_code' => 'S-100', 'sample_type' => 'mlijeko',
                'collected_at' => now()->toDateTimeString(), 'tests_requested' => ['Mastitis'], 'status' => 'completed',
                'results' => [['name' => 'SCC', 'value' => '200', 'unit' => 'x1000/ml', 'ref_low' => '0', 'ref_high' => '400', 'flag' => 'N']],
                'released_to_owner' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $sample = LabSample::query()->where('sample_code', 'S-100')->firstOrFail();
        $this->assertSame($this->org->id, $sample->organization_id);
        $this->assertNotNull($sample->released_at);
        $this->assertSame(1, Notification::query()->where('type', 'lab_sample.result_ready')->count());
    }

    #[Test]
    public function theSampleListShowsOnlyThePracticesOwnSamples(): void
    {
        $mine = $this->makeOwner($this->org, 'm@example.test');
        $theirs = $this->makeOwner($this->orgB, 't@example.test');
        $make = fn ($org, $owner, $code) => LabSample::withoutGlobalScopes()->create([
            'organization_id' => $org->id, 'owner_id' => $owner->id, 'sample_code' => $code, 'sample_type' => 'krv', 'collected_at' => now(),
            'farm_id' => Farm::forceCreate(['organization_id' => $org->id, 'owner_id' => $owner->id, 'name' => 'F'.$code, 'is_active' => true])->id,
        ]);
        $a = $make($this->org, $mine, 'A-1');
        $b = $make($this->orgB, $theirs, 'B-1');

        Livewire::test(ListLabSamples::class)->assertCanSeeTableRecords([$a])->assertCanNotSeeTableRecords([$b]);
    }

    #[Test]
    public function staffManageHerdAnimalsHealthAndReproductiveEventsOnAFarm(): void
    {
        $owner = $this->makeOwner($this->org, 'o2@example.test');
        $farm = Farm::forceCreate(['organization_id' => $this->org->id, 'owner_id' => $owner->id, 'name' => 'Farma', 'is_active' => true]);
        $species = $this->makeSpecies();
        $args = ['ownerRecord' => $farm, 'pageClass' => EditFarm::class];

        Livewire::test(HerdAnimalsRelationManager::class, $args)
            ->callTableAction('create', data: ['ear_tag' => 'BA-77', 'species_id' => $species->id, 'sex' => 'female', 'status' => 'active'])
            ->assertHasNoTableActionErrors();
        $animal = HerdAnimal::query()->where('ear_tag', 'BA-77')->firstOrFail();
        $this->assertSame($this->org->id, $animal->organization_id);

        Livewire::test(HealthEventsRelationManager::class, $args)
            ->callTableAction('create', data: ['event_type' => 'vaccination', 'title' => 'Vakcinacija', 'performed_at' => now()->toDateTimeString(), 'owner_visible' => true])
            ->assertHasNoTableActionErrors();
        $this->assertSame(1, $farm->healthEvents()->count());
        $this->assertNotNull($farm->healthEvents()->first()->performed_by_name);

        Livewire::test(ReproductiveEventsRelationManager::class, $args)
            ->callTableAction('create', data: ['herd_animal_id' => $animal->id, 'event_type' => 'insemination', 'event_date' => now()->toDateString(), 'expected_calving_date' => now()->addDays(280)->toDateString()])
            ->assertHasNoTableActionErrors();
        $this->assertSame(1, $farm->reproductiveEvents()->count());
    }
}
