<?php

namespace Tests\Feature\Directory;

use App\Models\DirectoryProfile;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\TestCase;

/** VD-08: javni JSON API imenika ustanova, kao ograničena DB uloga (RLS propušta samo active/claimed). */
class DirectoryProfileApiTest extends TestCase
{
    use UsesRlsRole;

    protected function setUp(): void
    {
        parent::setUp();
        $make = fn (string $slug, string $city, string $status, array $extra = []) => DirectoryProfile::create($extra + [
            'slug' => $slug, 'name' => 'Ustanova '.$slug, 'kind' => 'station', 'city' => ucfirst($city), 'city_slug' => $city,
            'address' => 'Ulica 1', 'phone' => '033/111-222', 'status' => $status,
        ]);
        $make('javna-sa', 'sarajevo', 'active', ['has_emergency' => true, 'email' => 'tajni-kontakt@example.test']);
        $make('javna-ze', 'zenica', 'claimed', ['serves_livestock' => true]);
        $make('skrivena', 'sarajevo', 'hidden');
        $make('uklonjena', 'sarajevo', 'removed');
        $this->actAsAppRole();
    }

    #[Test]
    public function listsOnlyPublicProfilesWithPaginationMeta(): void
    {
        $r = $this->getJson('/api/public/directory')->assertOk();

        $this->assertSame(['javna-sa', 'javna-ze'], collect($r->json('data'))->pluck('slug')->all());
        $this->assertSame(2, $r->json('meta.total'));
        $this->assertArrayNotHasKey('status', $r->json('data.0'));
        $this->assertArrayNotHasKey('claimed_organization_id', $r->json('data.0'));
    }

    #[Test]
    public function filtersByCityAnimalsAndEmergency(): void
    {
        $this->assertSame(['javna-sa'], collect($this->getJson('/api/public/directory?city=sarajevo')->json('data'))->pluck('slug')->all());
        $this->assertSame(['javna-ze'], collect($this->getJson('/api/public/directory?animals=livestock')->json('data'))->pluck('slug')->all());
        $this->assertSame(['javna-sa'], collect($this->getJson('/api/public/directory?emergency=1')->json('data'))->pluck('slug')->all());
        $this->getJson('/api/public/directory?kind=zoo')->assertStatus(422);
    }

    #[Test]
    public function showReturnsPublicProfileAndHiddenOnesAre404(): void
    {
        $this->getJson('/api/public/directory/javna-sa')->assertOk()->assertJsonPath('data.name', 'Ustanova javna-sa')->assertJsonPath('data.claimed', false);
        $this->getJson('/api/public/directory/skrivena')->assertNotFound();
        $this->getJson('/api/public/directory/uklonjena')->assertNotFound();
    }
}
