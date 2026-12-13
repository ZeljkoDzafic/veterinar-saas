<?php

namespace Tests\Feature\Portal;

use App\Models\Animal;
use App\Models\AnimalPublicProfile;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\Practitioner;
use App\Models\PromoBanner;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\OwnerPortalHttp;
use Tests\Support\PortFixtures;
use Tests\Support\TenantRowFactory;
use Tests\TestCase;

/**
 * 006 P0-9/P0-10: favoriti, prijava izgubljenog ljubimca, javni QR profil i promo baneri.
 * Svaki zahtjev ide kao neprivilegovana aplikativna rola pod vlasničkim RLS kontekstom.
 */
class OwnerMobileFeaturesTest extends TestCase
{
    use OwnerPortalHttp;
    use PortFixtures;
    use UsesRlsRole;

    private Organization $org;

    private Organization $orgB;

    private Owner $ownerA;

    private Owner $ownerA2;

    private Animal $petA;

    private Animal $petA2;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        RateLimiter::clear('x');

        $this->org = $this->makeOrg('Ambulanta A');
        $this->orgB = $this->makeOrg('Ambulanta B');
        $this->org->forceFill(['phone' => '+38733111222', 'city' => 'Sarajevo'])->save();
        $this->ownerA = $this->makeOwner($this->org, 'a@example.test', 'Ana');
        $this->ownerA2 = $this->makeOwner($this->org, 'a2@example.test', 'Ante');
        $this->petA = $this->makeAnimal($this->org, $this->ownerA, 'Reks');
        $this->petA->forceFill(['microchip' => '977200000012345', 'color' => 'smeđa'])->save();
        $this->petA2 = $this->makeAnimal($this->org, $this->ownerA2, 'Maza');
        $this->asOwnerWithoutFks(fn () => TenantRowFactory::insert('directory_listings', ['organization_id' => $this->orgB->id, 'status' => 'published']));

        $this->actAsAppRole();
        $this->setDbContext(null);
    }

    // ------------------------------------------------------------------ favorites

    #[Test]
    public function anOwnerFavoritesAPublishedPracticeIdempotentlyAndListsAndRemovesIt(): void
    {
        $h = $this->bearer($this->ownerA);
        $first = $this->postJson('/api/portal/favorites', ['practice' => $this->orgB->slug], $h)->assertCreated();
        $this->postJson('/api/portal/favorites', ['practice' => $this->orgB->slug], $h)->assertOk()->assertJsonPath('data.id', $first->json('data.id'));

        $list = $this->getJson('/api/portal/favorites', $h)->assertOk();
        $this->assertCount(1, $list->json('data'));
        $this->assertSame('practice', $list->json('data.0.type'));
        $this->assertSame($this->orgB->slug, $list->json('data.0.practice.slug'));
        $this->assertSame(['name', 'slug', 'city', 'phone'], array_keys($list->json('data.0.practice')));

        $this->deleteJson('/api/portal/favorites/'.$first->json('data.id'), [], $h)->assertOk();
        $this->assertCount(0, $this->getJson('/api/portal/favorites', $h)->json('data'));
    }

    #[Test]
    public function favoritesRefuseUnpublishedPracticesAndForeignPractitionersAndStayPrivatePerOwner(): void
    {
        $h = $this->bearer($this->ownerA);
        $this->postJson('/api/portal/favorites', ['practice' => $this->org->slug], $h)->assertNotFound(); // bez objavljenog direktorijuma
        $this->postJson('/api/portal/favorites', ['practice' => 'ne-postoji'], $h)->assertNotFound();

        $foreignVet = $this->asOwner(fn () => Practitioner::forceCreate(['organization_id' => $this->orgB->id, 'first_name' => 'Tudji', 'last_name' => 'Vet', 'provider_role' => 'vet', 'is_active' => true]));
        $ownVet = $this->asOwner(fn () => Practitioner::forceCreate(['organization_id' => $this->org->id, 'first_name' => 'Moj', 'last_name' => 'Vet', 'provider_role' => 'vet', 'is_active' => true]));
        $this->postJson('/api/portal/favorites', ['practitioner_id' => $foreignVet->id], $h)->assertNotFound();
        $fav = $this->postJson('/api/portal/favorites', ['practitioner_id' => $ownVet->id], $h)->assertCreated();
        $this->assertSame('practitioner', $fav->json('data.type'));
        $this->assertSame('Moj Vet', $fav->json('data.practitioner.name'));

        // drugi vlasnik ne vidi i ne briše tuđe
        $h2 = $this->bearer($this->ownerA2);
        $this->assertCount(0, $this->getJson('/api/portal/favorites', $h2)->json('data'));
        $this->deleteJson('/api/portal/favorites/'.$fav->json('data.id'), [], $h2)->assertNotFound();
    }

    // ------------------------------------------------------------------ lost pets

    #[Test]
    public function aLostPetIsReportedWithPersonalDataStrippedAndOnlyForOwnPets(): void
    {
        $h = $this->bearer($this->ownerA);
        $res = $this->postJson('/api/portal/lost-pets', [
            'animal_id' => $this->petA->id, 'last_seen_area' => 'Grbavica, nazovite 061 123 456',
            'description' => 'Ima ogrlicu. Zovite me: ana@example.test ili +387 61 123 456', 'last_seen_at' => now()->subHours(2)->toDateTimeString(),
            'lat' => 43.85, 'lng' => 18.39,
        ], $h)->assertCreated();

        $report = $this->asOwner(fn () => DB::table('lost_pet_reports')->first());
        $this->assertStringNotContainsString('061 123', (string) $report->last_seen_area);
        $this->assertStringNotContainsString('ana@example.test', (string) $report->description);
        $this->assertStringNotContainsString('+387', (string) $report->description);
        $this->assertFalse((bool) $report->show_animal_name);
        $this->assertFalse(array_key_exists('latitude', (array) $report));

        $this->postJson('/api/portal/lost-pets', ['animal_id' => $this->petA->id], $h)->assertStatus(409);
        $this->postJson('/api/portal/lost-pets', ['animal_id' => $this->petA2->id], $h)->assertNotFound();
        $this->assertSame(1, $this->asOwner(fn () => DB::table('lost_pet_reports')->count()));
        $this->assertNotEmpty($res->json('data.public_id'));
    }

    #[Test]
    public function thePublicLostPetListIsAnAllowListWithoutOwnerDataCoordinatesOrIds(): void
    {
        $h = $this->bearer($this->ownerA);
        $created = $this->postJson('/api/portal/lost-pets', ['animal_id' => $this->petA->id, 'last_seen_area' => 'Grbavica', 'description' => 'Smeđi pas'], $h)->assertCreated();
        $publicId = $created->json('data.public_id');

        $list = $this->getJson('/api/public/lost-pets')->assertOk();
        $this->assertCount(1, $list->json('data'));
        $item = $list->json('data.0');
        $this->assertSame($publicId, $item['id']);
        $this->assertSame('Grbavica', $item['last_seen_area']);
        $this->assertArrayNotHasKey('name', $item['pet']); // opt-in nije dat
        $this->assertArrayNotHasKey('microchip', $item['pet']);
        $this->assertSame('+38733111222', $item['contact']['phone']);

        $raw = $this->getJson('/api/public/lost-pets/'.$publicId)->assertOk()->getContent();
        foreach (['Ana', 'a@example.test', '+38761000000', 'Ulica 1', '1234567890123', 'Reks', '977200000012345', 'latitude', 'longitude', 'owner'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $raw, "javni odgovor ne smije sadržavati {$forbidden}");
        }
        $this->assertSame(['id', 'status', 'pet', 'last_seen_area', 'last_seen_at', 'description', 'reported_at', 'contact', 'photo_url'], array_keys($this->getJson('/api/public/lost-pets/'.$publicId)->json('data')));

        $this->getJson('/api/public/lost-pets/00000000-0000-4000-8000-000000000000')->assertNotFound();
        $this->getJson('/api/public/lost-pets/1')->assertNotFound();
    }

    #[Test]
    public function theAnimalNameIsPublicOnlyWhenTheOwnerOptsIn(): void
    {
        $created = $this->postJson('/api/portal/lost-pets', ['animal_id' => $this->petA->id, 'show_animal_name' => true], $this->bearer($this->ownerA))->assertCreated();
        $this->getJson('/api/public/lost-pets/'.$created->json('data.public_id'))->assertOk()->assertJsonPath('data.pet.name', 'Reks');
    }

    #[Test]
    public function aResolvedOrOldReportDisappearsFromThePublicListAndOthersCannotResolveIt(): void
    {
        $h = $this->bearer($this->ownerA);
        $created = $this->postJson('/api/portal/lost-pets', ['animal_id' => $this->petA->id], $h)->assertCreated();
        $this->postJson('/api/portal/lost-pets/'.$created->json('data.id').'/resolve', ['status' => 'found'], $this->bearer($this->ownerA2))->assertNotFound();

        $this->postJson('/api/portal/lost-pets/'.$created->json('data.id').'/resolve', ['status' => 'found'], $h)->assertOk()->assertJsonPath('data.status', 'found');
        $this->assertCount(0, $this->getJson('/api/public/lost-pets')->json('data'));
        $this->getJson('/api/public/lost-pets/'.$created->json('data.public_id'))->assertNotFound();
        $this->postJson('/api/portal/lost-pets/'.$created->json('data.id').'/resolve', ['status' => 'closed'], $h)->assertStatus(422);

        // stara aktivna prijava također nestaje iz javne liste
        $again = $this->postJson('/api/portal/lost-pets', ['animal_id' => $this->petA->id], $h)->assertCreated();
        $this->asOwner(fn () => DB::table('lost_pet_reports')->where('id', $again->json('data.id'))->update(['created_at' => now()->subDays(90)]));
        $this->assertCount(0, $this->getJson('/api/public/lost-pets')->json('data'));
    }

    // ------------------------------------------------------------------ QR profile

    #[Test]
    public function thePublicProfileIsOffUntilTheOwnerEnablesItAndThenShowsOnlyTheMinimum(): void
    {
        $h = $this->bearer($this->ownerA);
        $this->getJson('/api/portal/animals/'.$this->petA->id.'/public-profile', $h)->assertOk()->assertJsonPath('data.enabled', false);

        $res = $this->putJson('/api/portal/animals/'.$this->petA->id.'/public-profile', [], $h)->assertOk();
        $this->assertTrue($res->json('data.enabled'));
        $this->assertStringContainsString('<svg', (string) $res->json('data.qr_svg'));
        $url = (string) $res->json('data.url');
        $this->assertMatchesRegularExpression('#/pet/[0-9a-f]{48}$#', $url);
        $token = basename($url);

        $public = $this->getJson('/api/public/pet-profiles/'.$token)->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertArrayNotHasKey('name', $public->json('data.pet'));
        $this->assertArrayNotHasKey('microchip', $public->json('data.pet'));
        $this->assertSame('smeđa', $public->json('data.pet.color'));
        $this->assertSame('+38733111222', $public->json('data.contact.phone'));
        foreach (['Ana', 'a@example.test', '+38761000000', 'Ulica 1', '1234567890123', 'Reks', '977200000012345'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $public->getContent());
        }

        // opt-in za ime i mikročip
        $this->putJson('/api/portal/animals/'.$this->petA->id.'/public-profile', ['show_name' => true, 'show_microchip' => true], $h)->assertOk();
        $this->getJson('/api/public/pet-profiles/'.$token)->assertOk()->assertJsonPath('data.pet.name', 'Reks')->assertJsonPath('data.pet.microchip', '977200000012345');
    }

    #[Test]
    public function theTokenIsStoredHashedAndEncryptedAndRotationOrDisableRevokesIt(): void
    {
        $h = $this->bearer($this->ownerA);
        $token = basename((string) $this->putJson('/api/portal/animals/'.$this->petA->id.'/public-profile', [], $h)->json('data.url'));

        $row = $this->asOwner(fn () => DB::table('animal_public_profiles')->first());
        $this->assertNotSame($token, $row->token);
        $this->assertStringNotContainsString($token, (string) $row->token);
        $this->assertSame(hash('sha256', $token), $row->token_hash);

        $new = basename((string) $this->postJson('/api/portal/animals/'.$this->petA->id.'/public-profile/rotate', [], $h)->assertOk()->json('data.url'));
        $this->assertNotSame($token, $new);
        $this->getJson('/api/public/pet-profiles/'.$token)->assertNotFound();
        $this->getJson('/api/public/pet-profiles/'.$new)->assertOk();

        $this->deleteJson('/api/portal/animals/'.$this->petA->id.'/public-profile', [], $h)->assertOk()->assertJsonPath('data.enabled', false);
        $this->getJson('/api/public/pet-profiles/'.$new)->assertNotFound();
        $this->getJson('/api/public/pet-profiles/'.str_repeat('a', 48))->assertNotFound();
    }

    #[Test]
    public function theHumanPageRendersTheSameMinimumAndAnOwnerCannotManageSomeoneElsesPet(): void
    {
        $h = $this->bearer($this->ownerA);
        $token = basename((string) $this->putJson('/api/portal/animals/'.$this->petA->id.'/public-profile', [], $h)->json('data.url'));

        $page = $this->get('/pet/'.$token)->assertOk();
        $page->assertSee('+38733111222');
        $page->assertDontSee('Reks');
        $page->assertDontSee('a@example.test');
        $page->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/pet/'.str_repeat('b', 48))->assertNotFound();

        $this->putJson('/api/portal/animals/'.$this->petA2->id.'/public-profile', [], $h)->assertNotFound();
        $this->getJson('/api/portal/animals/'.$this->petA2->id.'/public-profile', $h)->assertNotFound();
    }

    // ------------------------------------------------------------------ banners

    #[Test]
    public function onlyCurrentlyActiveBannersOfThePracticeAreReturnedWithSafeUrls(): void
    {
        $mk = fn (array $a) => $this->asOwner(fn () => PromoBanner::forceCreate($a + ['organization_id' => $this->org->id, 'title' => 'x', 'is_active' => true, 'sort_order' => 0]));
        $mk(['title' => 'Aktivan', 'sort_order' => 1, 'link_url' => 'https://primjer.ba/akcija', 'image_url' => 'javascript:alert(1)']);
        $mk(['title' => 'Prvi', 'sort_order' => 0, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay()]);
        $mk(['title' => 'Ugasen', 'is_active' => false]);
        $mk(['title' => 'Istekao', 'ends_at' => now()->subHour()]);
        $mk(['title' => 'Buduci', 'starts_at' => now()->addDay()]);
        $this->asOwner(fn () => PromoBanner::forceCreate(['organization_id' => $this->orgB->id, 'title' => 'Tudji', 'is_active' => true]));

        $portal = $this->getJson('/api/portal/banners', $this->bearer($this->ownerA))->assertOk();
        $this->assertSame(['Prvi', 'Aktivan'], collect($portal->json('data'))->pluck('title')->all());
        $this->assertSame('https://primjer.ba/akcija', $portal->json('data.1.link_url'));
        $this->assertNull($portal->json('data.1.image_url')); // nesigurna šema se ne vraća

        $public = $this->getJson('/api/public/'.$this->org->slug.'/banners')->assertOk();
        $this->assertSame(['Prvi', 'Aktivan'], collect($public->json('data'))->pluck('title')->all());
        $this->getJson('/api/public/ne-postoji/banners')->assertNotFound();
    }

    #[Test]
    public function allNewPortalEndpointsRequireAPortalToken(): void
    {
        foreach (['/api/portal/favorites', '/api/portal/lost-pets', '/api/portal/banners', '/api/portal/booking/services'] as $uri) {
            $this->getJson($uri)->assertUnauthorized();
        }
        $this->assertInstanceOf(AnimalPublicProfile::class, new AnimalPublicProfile);
    }
}
