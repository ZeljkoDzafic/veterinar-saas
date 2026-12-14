<?php

namespace Tests\Feature\Geo;

use App\Support\Geo\BosniaEntity;
use App\Support\Geo\GeoSeeder;
use App\Support\Geo\GeoService;
use App\Support\Geo\Models\GeoCity;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\GeoFixture;
use Tests\TestCase;

class GeoModuleTest extends TestCase
{
    use GeoFixture;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['geo.kosovo_mode' => 'serbia', 'geo.route.cache_seconds' => 0]);
        $this->seedGeoFixture();
    }

    private function names(array $results): array
    {
        return array_map(fn ($r) => $r['name_latin'], $results);
    }

    #[Test]
    public function searchIgnoresDiacriticsAndScript(): void
    {
        $svc = app(GeoService::class);
        $this->assertSame(['Čačak'], $this->names($svc->searchCities('Cacak')));
        $this->assertSame(['Čačak'], $this->names($svc->searchCities('Čačak')));
        $this->assertSame(['Čačak'], $this->names($svc->searchCities('Чачак')));
        $this->assertSame(['Čačak'], $this->names($svc->searchCities('cac')));
        $this->assertSame(['Sarajevo'], $this->names($svc->searchCities('Sarajevo')));
        $this->assertSame(['Sarajevo'], $this->names($svc->searchCities('sar', 'BA')));
        $this->assertSame([], $svc->searchCities('zzzz'));
    }

    #[Test]
    public function djAndPlainDBothFindDjakovo(): void
    {
        $svc = app(GeoService::class);
        $this->assertSame(['Đakovo'], $this->names($svc->searchCities('Đak')));
        $this->assertSame(['Đakovo'], $this->names($svc->searchCities('Djakovo')));
        $this->assertSame(['Đakovo'], $this->names($svc->searchCities('dakovo')));
    }

    #[Test]
    public function likeWildcardsInQueriesAreTreatedLiterally(): void
    {
        $this->assertSame([], app(GeoService::class)->searchCities('%'));
        $this->assertSame([], app(GeoService::class)->searchCities('_'));
    }

    #[Test]
    public function countryFilterAndPopulationOrdering(): void
    {
        $svc = app(GeoService::class);
        $this->assertSame(['Zagreb', 'Đakovo'], $this->names($svc->searchCities('', 'HR')));
        $this->assertSame([], $svc->searchCities('Sarajevo', 'HR'));
    }

    #[Test]
    public function displayNameFollowsTheLocale(): void
    {
        $city = GeoCity::query()->where('geonames_id', 4)->firstOrFail();
        $this->assertSame('Чачак', $city->localizedName('sr_Cyrl'));
        $this->assertSame('Čačak', $city->localizedName('sr'));
        $this->assertSame('Čačak', $city->localizedName('bs'));
        $this->assertSame('Đakovo', GeoCity::query()->where('geonames_id', 6)->firstOrFail()->localizedName('sr-Cyrl'), 'falls back to the Latin name when no Cyrillic one exists');
    }

    #[Test]
    public function bosnianEntityIsDerivedFromTheCity(): void
    {
        $sarajevo = GeoCity::query()->where('geonames_id', 1)->firstOrFail();
        $banjaLuka = GeoCity::query()->where('geonames_id', 2)->firstOrFail();
        $brcko = GeoCity::query()->where('geonames_id', 3)->firstOrFail();
        $cacak = GeoCity::query()->where('geonames_id', 4)->firstOrFail();

        $this->assertSame('fbih', BosniaEntity::code($sarajevo));
        $this->assertSame('ba-fbih', BosniaEntity::fiscalJurisdiction($sarajevo));
        $this->assertSame('ba-srp', BosniaEntity::fiscalJurisdiction($banjaLuka->id));
        $this->assertSame('brcko', BosniaEntity::code($brcko));
        $this->assertNull(BosniaEntity::fiscalJurisdiction($brcko), 'Brcko fails closed until confirmed');
        config(['geo.brcko_fiscal_jurisdiction' => 'ba-fbih']);
        $this->assertSame('ba-fbih', BosniaEntity::fiscalJurisdiction($brcko));
        $this->assertNull(BosniaEntity::code($cacak));
        $this->assertNull(BosniaEntity::fiscalJurisdiction(null));
    }

    #[Test]
    public function kosovoIsPartOfSerbiaByDefault(): void
    {
        $svc = app(GeoService::class);
        $this->assertContains('Priština', $this->names($svc->searchCities('', 'RS')));
        $this->assertSame([], $svc->searchCities('', 'XK'));
        $this->assertSame(['BA', 'HR', 'RS'], $svc->countries()->pluck('code')->sort()->values()->all());
        $this->assertSame('RS', GeoCity::query()->where('geonames_id', 5)->firstOrFail()->effectiveCountry());
    }

    #[Test]
    public function kosovoModeSeparateMovesTheSameDataToItsOwnCountry(): void
    {
        config(['geo.kosovo_mode' => 'separate']);
        Cache::flush();
        $svc = app(GeoService::class);
        $this->assertNotContains('Priština', $this->names($svc->searchCities('', 'RS')));
        $this->assertSame(['Priština'], $this->names($svc->searchCities('', 'XK')));
        $this->assertContains('XK', $svc->countries()->pluck('code')->all());
        $this->assertSame('XK', GeoCity::query()->where('geonames_id', 5)->firstOrFail()->effectiveCountry());
        $this->assertSame('RS', DB::table('geo_cities')->where('geonames_id', 5)->value('country_code'), 'data is unchanged by the mode');
    }

    #[Test]
    public function seederIsIdempotentAndDeactivatesInsteadOfDeleting(): void
    {
        $before = [DB::table('geo_countries')->count(), DB::table('geo_regions')->count(), DB::table('geo_cities')->count()];
        $ids = DB::table('geo_cities')->orderBy('geonames_id')->pluck('id', 'geonames_id')->all();
        $this->seedGeoFixture();
        $this->seedGeoFixture();
        $this->assertSame($before, [DB::table('geo_countries')->count(), DB::table('geo_regions')->count(), DB::table('geo_cities')->count()]);
        $this->assertSame($ids, DB::table('geo_cities')->orderBy('geonames_id')->pluck('id', 'geonames_id')->all(), 'ids stay stable');
        $this->assertSame(DB::table('geo_regions')->where('code', 'm-sa')->value('parent_id'), DB::table('geo_regions')->where('code', 'ba-k9')->value('id'));

        $data = $this->geoData();
        array_pop($data['cities']);
        $path = tempnam(sys_get_temp_dir(), 'geo');
        file_put_contents($path, json_encode($data));
        $r = app(GeoSeeder::class)->run($path);
        unlink($path);
        $this->assertSame(1, $r['deactivated']);
        $this->assertSame(count($ids), DB::table('geo_cities')->count(), 'nothing deleted');
    }

    #[Test]
    public function referenceTablesCarryNoTenantColumns(): void
    {
        foreach (['geo_countries', 'geo_regions', 'geo_cities'] as $table) {
            foreach (['organization_id', 'tenant_id', 'user_id'] as $col) {
                $this->assertFalse(Schema::hasColumn($table, $col), "{$table}.{$col}");
            }
        }
    }
}
