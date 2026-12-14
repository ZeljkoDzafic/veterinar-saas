<?php

namespace Tests\Feature\Directory;

use App\Models\DirectoryProfile;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\GeoFixture;
use Tests\TestCase;

class DirectoryGeoCityTest extends TestCase
{
    use GeoFixture;

    private function profile(array $attrs): DirectoryProfile
    {
        return DirectoryProfile::forceCreate(array_merge(['slug' => 'p-'.uniqid(), 'name' => 'Ambulanta', 'kind' => 'ambulance', 'city' => 'x', 'city_slug' => 'x'], $attrs));
    }

    #[Test]
    public function pickingAGeoCityMakesTheProfileCanonical(): void
    {
        $this->seedGeoFixture();
        $id = DB::table('geo_cities')->where('geonames_id', 2)->value('id');

        $p = $this->profile(['city' => 'banjaluka', 'city_slug' => 'banjaluka', 'city_id' => $id]);

        $this->assertSame('Banja Luka', $p->city);
        $this->assertSame('banja-luka', $p->city_slug);
        $this->assertSame('RS', $p->entity);
        $this->assertSame('BA', $p->country_code);
    }

    #[Test]
    public function fbihCityGetsCanton(): void
    {
        $this->seedGeoFixture();
        $id = DB::table('geo_cities')->where('geonames_id', 1)->value('id');

        $p = $this->profile(['city_id' => $id]);

        $this->assertSame('FBiH', $p->entity);
        $this->assertSame('Kanton Sarajevo', $p->canton);
    }

    #[Test]
    public function freeTextProfilesStayUntouched(): void
    {
        $p = $this->profile(['city' => 'Neko Selo', 'city_slug' => '', 'entity' => 'RS']);

        $this->assertSame('Neko Selo', $p->city);
        $this->assertSame('neko-selo', $p->city_slug);
        $this->assertSame('RS', $p->entity);
        $this->assertNull($p->city_id);
    }
}
