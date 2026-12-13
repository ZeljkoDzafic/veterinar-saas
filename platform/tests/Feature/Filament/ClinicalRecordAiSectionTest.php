<?php

namespace Tests\Feature\Filament;

use App\Domain\Clinical\Ai\AiGateway;
use App\Filament\Practice\Resources\ClinicalRecordResource\Pages\CreateClinicalRecord;
use App\Models\Organization;
use App\Support\Tenancy\TenantContext;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FakeAiGateway;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/** ADR-0017: UI za AI nacrt postoji samo uz uključen flag i nikad ne snima zapis. */
class ClinicalRecordAiSectionTest extends TestCase
{
    use PortFixtures;

    private Organization $org;

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = $this->makeOrg('A');
        $this->org->forceFill(['settings' => ['ai' => ['note_draft' => true]]])->save();
        $staff = $this->makeUser('vet-ai@example.test');
        DB::table('user_organizations')->insert(['user_id' => $staff->id, 'organization_id' => $this->org->id, 'is_default' => true, 'joined_at' => now()]);
        $this->actingAs($staff);
        Filament::setCurrentPanel(Filament::getPanel('practice'));
        app(TenantContext::class)->setTenant($this->org);
    }

    #[Test]
    public function theSectionIsAbsentWhileTheFlagIsOff(): void
    {
        $this->assertFalse((bool) config('ai.note_draft.enabled'));

        Livewire::test(CreateClinicalRecord::class)
            ->assertDontSee(__('ai.draft.title'))
            ->assertDontSee(__('ai.draft.dictation'));
    }

    #[Test]
    public function withTheFlagOnTheDraftStaysOutOfTheRecordUntilTheVetConfirmsAndSaves(): void
    {
        config(['ai.note_draft.enabled' => true]);
        $gateway = new FakeAiGateway('Pas šepa na lijevu nogu.');
        $this->app->instance(AiGateway::class, $gateway);
        $before = DB::table('clinical_records')->count();

        $page = Livewire::test(CreateClinicalRecord::class)
            ->assertSee(__('ai.draft.title'))
            ->assertSee(__('ai.draft.warning'))
            ->fillForm(['record_type' => 'soap', 'ai_dictation' => 'pas šepa na lijevu nogu', 'ai_target' => 'subjective'])
            ->callAction(TestAction::make('aiGenerate')->schemaComponent('aiNoteDraft'))
            ->assertFormSet(['ai_draft' => 'Pas šepa na lijevu nogu.', 'subjective' => null]);

        $this->assertSame(1, $gateway->calls);
        $this->assertSame($before, DB::table('clinical_records')->count(), 'generisanje ne snima zapis');

        $page->fillForm(['ai_draft' => 'Pas šepa na lijevu nogu, od jutros.'])
            ->callAction(TestAction::make('aiAccept')->schemaComponent('aiNoteDraft'))
            ->assertFormSet(['subjective' => 'Pas šepa na lijevu nogu, od jutros.', 'ai_draft' => null]);

        $this->assertSame($before, DB::table('clinical_records')->count(), 'potvrda ubacuje tekst u formu, snima ga tek veterinar');
        $events = DB::table('audit_logs')->where('event_type', 'like', 'ai.note_draft.%')->pluck('event_type')->all();
        // audit_logs is partitioned and has no guaranteed row order without an ORDER BY; both events must exist exactly once.
        $this->assertEqualsCanonicalizing(['ai.note_draft.generated', 'ai.note_draft.confirmed'], $events);
    }
}
