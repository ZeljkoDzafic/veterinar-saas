<?php

namespace Tests\Feature;

use App\Filament\Practice\Resources\OwnerResource\Widgets\OwnerPetsWidget;
use App\Filament\Practice\Widgets\VaccinationScheduleWidget;
use App\Models\Species;
use App\Models\Vaccination;
use App\Models\Vaccine;
use App\Support\Brand\Brand;
use App\Support\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

class BrandRedesignTest extends TestCase
{
    use PortFixtures;

    private static function lum(string $hex): float
    {
        $c = array_map(fn ($v) => hexdec($v) / 255, str_split(ltrim($hex, '#'), 2));
        $c = array_map(fn ($v) => $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4, $c);

        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }

    private static function contrast(string $a, string $b): float
    {
        [$l1, $l2] = [self::lum($a), self::lum($b)];

        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    }

    /** @return array<string, array{string, string}> */
    public static function tokenPairs(): array
    {
        return [
            'muted on cream' => ['#4A5A51', '#FBF7F0'],
            'muted on sand' => ['#4A5A51', '#F3E9D7'],
            'orange text on cream' => ['#B84E12', '#FBF7F0'],
            'white on forest fill (done cell)' => ['#FFFFFF', '#1F4D3A'],
            'dark: ink on surface' => ['#F3E9D7', '#122E23'],
            'dark: muted on surface' => ['#B9C7BE', '#122E23'],
            'dark: muted on sand-dark' => ['#B9C7BE', '#183D2E'],
            'dark: forest text on bg' => ['#8FC7A8', '#0B1D16'],
            'dark: on-orange on orange button' => ['#2A1203', '#F29A57'],
            'farm panel: muted on deep' => ['#C4D2C9', '#122E23'],
            'farm panel: soon badge' => ['#2A1203', '#F29A57'],
        ];
    }

    #[Test]
    #[DataProvider('tokenPairs')]
    public function newTokenPairsMeetWcagAa(string $fg, string $bg): void
    {
        $this->assertGreaterThanOrEqual(4.5, self::contrast($fg, $bg));
    }

    #[Test]
    public function fontsAreSelfHostedWithLatinExtForSerbianLetters(): void
    {
        foreach (['nunito-latin', 'nunito-latin-ext', 'nunito-cyrillic', 'figtree-latin', 'figtree-latin-ext'] as $f) {
            $this->assertFileExists(public_path("brand/fonts/{$f}.woff2"));
        }
        $css = (string) file_get_contents(public_path('brand/brand.css'));
        $this->assertStringContainsString("'Nunito'", $css);
        $this->assertStringContainsString("'Figtree'", $css);
        $this->assertStringNotContainsString('fonts.googleapis', $css);
    }

    #[Test]
    public function landingHasPetsAndFarmersSectionsAndNoThirdPartyFontHost(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('id="kucni-ljubimci"', $html);
        $this->assertStringContainsString('id="gazdinstva"', $html);
        $this->assertStringContainsString('Za poljoprivrednike', $html);
        $this->assertStringContainsString('Karence', $html);
        $this->assertStringContainsString('class="mv-strip', $html);
        $this->assertStringNotContainsString('fonts.bunny.net', $html);
        $this->assertStringNotContainsString('fonts.googleapis', $html);
        $this->assertDoesNotMatchRegularExpression('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $html);
    }

    #[Test]
    public function landingKeysExistInEveryLocale(): void
    {
        $base = array_keys(require lang_path('sr/app.php'));
        foreach (['bs', 'hr', 'en', 'sr-Cyrl'] as $loc) {
            $this->assertSame([], array_values(array_diff($base, array_keys(require lang_path("{$loc}/app.php")))), "missing keys in {$loc}");
        }
        $this->assertCount(12, (require lang_path('sr/app.php'))['months_short']);
    }

    #[Test]
    public function everySilhouetteRenders(): void
    {
        foreach (['dog', 'cat', 'cow', 'horse', 'sheep', 'hen'] as $type) {
            $svg = View::make('brand.animal', ['type' => $type, 'class' => 'x'])->render();
            $this->assertStringContainsString('<svg', $svg);
            $this->assertStringContainsString('aria-hidden="true"', $svg);
        }
    }

    #[Test]
    public function silhouetteMapsSpeciesCodes(): void
    {
        $this->assertSame('cat', Brand::silhouette('FELINE'));
        $this->assertSame('cow', Brand::silhouette('BOVINE'));
        $this->assertSame('horse', Brand::silhouette('EQUINE'));
        $this->assertSame('sheep', Brand::silhouette('OVINE'));
        $this->assertSame('hen', Brand::silhouette('AVIAN'));
        $this->assertSame('dog', Brand::silhouette('CANINE'));
        $this->assertSame('dog', Brand::silhouette(null));
    }

    #[Test]
    public function iconsAndManifestFilesExist(): void
    {
        foreach (['favicon.svg', 'favicon-32.png', 'icon.svg', 'icon-maskable.svg', 'icon-192.png', 'icon-512.png', 'icon-maskable-512.png', 'apple-touch-icon.png', 'empty-light.svg', 'empty-dark.svg'] as $f) {
            $this->assertFileExists(public_path("brand/{$f}"));
        }
    }

    #[Test]
    public function panelsUseLocalFontAndBrandStylesheets(): void
    {
        $html = $this->get('/practice/login')->assertOk()->getContent();

        $this->assertStringContainsString('brand/filament.css', $html);
        $this->assertStringNotContainsString('fonts.bunny.net', $html);
    }

    private function actAsStaff($org): void
    {
        $user = $this->makeUser('staff'.$org->id.'@example.test');
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('practice'));
        app(TenantContext::class)->setTenant($org);
    }

    #[Test]
    public function scheduleWidgetShowsEmptyStateThenOverdueAndUpcomingStrips(): void
    {
        $org = $this->makeOrg('Ambulanta');
        $this->actAsStaff($org);

        Livewire::test(VaccinationScheduleWidget::class)->assertSee(__('app.schedule_empty_title'));

        $owner = $this->makeOwner($org, 'o@example.test');
        $animal = $this->makeAnimal($org, $owner, 'Reks');
        $vaccine = Vaccine::create(['code' => 'RAB', 'name' => 'Rabies', 'route' => 'SC']);
        Vaccination::forceCreate([
            'organization_id' => $org->id, 'animal_id' => $animal->id, 'owner_id' => $owner->id, 'vaccine_id' => $vaccine->id,
            'administered_by' => auth()->id(), 'route' => 'SC', 'administered_at' => now()->subMonths(11),
            'next_due_at' => now()->subDays(2)->toDateString(),
        ]);

        Livewire::test(VaccinationScheduleWidget::class)
            ->assertSee('Reks')
            ->assertSee(__('app.schedule_overdue'))
            ->assertSee('mv-strip', false);
    }

    #[Test]
    public function scheduleWidgetNeverShowsAnotherTenantsAnimals(): void
    {
        $a = $this->makeOrg('A');
        $b = $this->makeOrg('B');
        $ownerB = $this->makeOwner($b, 'b@example.test');
        $animalB = $this->makeAnimal($b, $ownerB, 'TudjaZivotinja');
        $vaccine = Vaccine::create(['code' => 'RAB', 'name' => 'Rabies', 'route' => 'SC']);
        $this->actAsStaff($a);
        Vaccination::forceCreate([
            'organization_id' => $b->id, 'animal_id' => $animalB->id, 'owner_id' => $ownerB->id, 'vaccine_id' => $vaccine->id,
            'administered_by' => auth()->id(), 'route' => 'SC', 'administered_at' => now()->subMonths(11),
            'next_due_at' => now()->addDays(3)->toDateString(),
        ]);

        Livewire::test(VaccinationScheduleWidget::class)->assertDontSee('TudjaZivotinja');
    }

    #[Test]
    public function ownerCardListsAllPetsOfTheOwner(): void
    {
        $org = $this->makeOrg('Ambulanta');
        $this->actAsStaff($org);
        $owner = $this->makeOwner($org, 'o@example.test');

        Livewire::test(OwnerPetsWidget::class, ['record' => $owner])->assertSee(__('app.owner_pets_empty_title'));

        $this->makeAnimal($org, $owner, 'Reks');
        $this->makeAnimal($org, $owner, 'Maza');
        Species::query()->count();

        Livewire::test(OwnerPetsWidget::class, ['record' => $owner])
            ->assertSee('Reks')->assertSee('Maza')->assertSee(__('app.card_title'));
    }
}
