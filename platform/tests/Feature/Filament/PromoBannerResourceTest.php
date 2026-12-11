<?php

namespace Tests\Feature\Filament;

use App\Filament\Practice\Resources\PromoBannerResource\Pages\CreatePromoBanner;
use App\Filament\Practice\Resources\PromoBannerResource\Pages\ListPromoBanners;
use App\Models\Organization;
use App\Models\PromoBanner;
use App\Support\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/** 006 P0-10: admin ambulante unosi promo banere; vidi samo svoje; samo https adrese. */
class PromoBannerResourceTest extends TestCase
{
    use PortFixtures;

    private Organization $org;

    private Organization $orgB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = $this->makeOrg('A');
        $this->orgB = $this->makeOrg('B');
        $staff = $this->makeUser('admin-banner@example.test');
        DB::table('user_organizations')->insert(['user_id' => $staff->id, 'organization_id' => $this->org->id, 'is_default' => true, 'joined_at' => now()]);
        $this->actingAs($staff);
        Filament::setCurrentPanel(Filament::getPanel('practice'));
        app(TenantContext::class)->setTenant($this->org);
    }

    #[Test]
    public function adminCreatesABannerForTheirOwnPractice(): void
    {
        Livewire::test(CreatePromoBanner::class)
            ->fillForm(['title' => 'Besplatan pregled', 'body' => 'Do kraja mjeseca', 'link_url' => 'https://primjer.ba/akcija', 'is_active' => true, 'sort_order' => 1])
            ->call('create')
            ->assertHasNoFormErrors();

        $banner = PromoBanner::query()->firstOrFail();
        $this->assertSame($this->org->id, $banner->organization_id);
        $this->assertSame('Besplatan pregled', $banner->title);
    }

    #[Test]
    public function unsafeUrlSchemesAndMissingTitlesAreRejected(): void
    {
        Livewire::test(CreatePromoBanner::class)
            ->fillForm(['title' => 'x', 'link_url' => 'javascript:alert(1)', 'image_url' => 'http://nije-https.ba/a.png'])
            ->call('create')
            ->assertHasFormErrors(['link_url', 'image_url']);

        Livewire::test(CreatePromoBanner::class)->fillForm(['title' => ''])->call('create')->assertHasFormErrors(['title' => 'required']);
        $this->assertSame(0, PromoBanner::query()->count());
    }

    #[Test]
    public function theListShowsOnlyThePracticesOwnBanners(): void
    {
        $mine = PromoBanner::forceCreate(['organization_id' => $this->org->id, 'title' => 'Moj', 'is_active' => true]);
        $theirs = PromoBanner::forceCreate(['organization_id' => $this->orgB->id, 'title' => 'Tudji', 'is_active' => true]);

        Livewire::test(ListPromoBanners::class)->assertCanSeeTableRecords([$mine])->assertCanNotSeeTableRecords([$theirs]);
    }
}
