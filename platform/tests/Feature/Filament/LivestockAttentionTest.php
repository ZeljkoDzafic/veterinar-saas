<?php

namespace Tests\Feature\Filament;

use App\Domain\Livestock\StaffLivestockOverview;
use App\Filament\Practice\Widgets\LivestockAttentionWidget;
use App\Models\Farm;
use App\Models\LabSample;
use App\Models\Organization;
use App\Models\WithdrawalConfirmation;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\TenderFixtures;
use Tests\TestCase;

/** OP-13: the practice sees withdrawal periods ending soon and samples that wait, for its own practice only. */
class LivestockAttentionTest extends TestCase
{
    use TenderFixtures;

    private Organization $org;

    private function farm(Organization $org, string $name): Farm
    {
        return Farm::forceCreate(['organization_id' => $org->id, 'owner_id' => $this->makeOwner($org, strtolower($name).'@example.test')->id, 'name' => $name, 'is_active' => true]);
    }

    private function withdrawal(Farm $farm, string $product, ?string $meat, ?string $milk = null): WithdrawalConfirmation
    {
        return WithdrawalConfirmation::forceCreate([
            'organization_id' => $farm->organization_id, 'farm_id' => $farm->id, 'product_key' => strtolower($product), 'product_name' => $product, 'rule_version' => 'test',
            'administered_at' => now()->subDays(2), 'meat_until' => $meat, 'milk_until' => $milk, 'confirmed_at' => now(), 'confirmed_by' => auth()->id(),
        ]);
    }

    private function sample(Farm $farm, string $code, string $status, string $collected, bool $released = false): LabSample
    {
        return LabSample::forceCreate([
            'organization_id' => $farm->organization_id, 'owner_id' => $farm->owner_id, 'farm_id' => $farm->id, 'sample_code' => $code, 'sample_type' => 'mlijeko',
            'collected_at' => $collected, 'status' => $status, 'released_to_owner' => $released, 'reported_at' => $status === 'completed' ? $collected : null,
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = $this->makeOrg('Stado osoblje');
        $this->actAsMember($this->memberOf($this->org, 'vet'), $this->org);
    }

    #[Test]
    public function onlyPeriodsEndingWithinTheWindowAreListedSoonestFirstAndOnlyForThisPractice(): void
    {
        $farm = $this->farm($this->org, 'Farma A');
        $this->withdrawal($farm, 'Lijek kasno', now()->addDays(6)->toDateTimeString());
        $this->withdrawal($farm, 'Lijek rano', now()->addDays(2)->toDateTimeString(), now()->addDays(30)->toDateTimeString());
        $this->withdrawal($farm, 'Lijek daleko', now()->addDays(40)->toDateTimeString());
        $this->withdrawal($farm, 'Lijek prosao', now()->subDay()->toDateTimeString());
        $this->withdrawal($this->farm($this->makeOrg('Tudja'), 'Tudja farma'), 'Tudji lijek', now()->addDays(1)->toDateTimeString());

        $rows = app(StaffLivestockOverview::class)->withdrawalsEndingSoon();

        $this->assertSame(['Lijek rano', 'Lijek kasno'], array_column($rows, 'product'));
        $this->assertSame(['meat', 'meat'], array_column($rows, 'kind'));
        $this->assertSame('Farma A', $rows[0]['subject']);
        $this->assertGreaterThanOrEqual(1, $rows[0]['days_left']);
    }

    #[Test]
    public function samplesThatWaitTooLongOrAreFinishedButNotReleasedAreListedAndFreshOrReleasedOnesAreNot(): void
    {
        $farm = $this->farm($this->org, 'Farma B');
        $this->sample($farm, 'S-STARI', 'sent_to_lab', now()->subDays(6)->toDateTimeString());
        $this->sample($farm, 'S-SVJEZ', 'received', now()->subHours(5)->toDateTimeString());
        $this->sample($farm, 'S-GOTOV', 'completed', now()->subDays(2)->toDateTimeString());
        $this->sample($farm, 'S-OSLOB', 'completed', now()->subDays(2)->toDateTimeString(), true);
        $this->sample($this->farm($this->makeOrg('Tudja 2'), 'Tudja farma 2'), 'S-TUDJ', 'received', now()->subDays(9)->toDateTimeString());

        $samples = app(StaffLivestockOverview::class)->samples();

        $this->assertSame(['S-STARI'], array_column($samples['waiting'], 'code'));
        $this->assertSame(['S-GOTOV'], array_column($samples['unreleased'], 'code'));
    }

    #[Test]
    public function theWidgetShowsTheSectionOnlyWhenThereIsSomethingToSee(): void
    {
        Livewire::test(LivestockAttentionWidget::class)->assertDontSee(__('livestock.staff.title'));

        $farm = $this->farm($this->org, 'Farma C');
        $this->withdrawal($farm, 'Lijek C', now()->addDays(3)->toDateTimeString());
        Livewire::test(LivestockAttentionWidget::class)->assertSee(__('livestock.staff.title'))->assertSee('Lijek C')->assertSee('Farma C');
    }
}
