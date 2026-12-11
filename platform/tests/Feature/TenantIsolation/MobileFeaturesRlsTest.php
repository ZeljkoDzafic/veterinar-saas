<?php

namespace Tests\Feature\TenantIsolation;

use App\Models\Organization;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\TenantRowFactory;
use Tests\TestCase;

/**
 * 006: owner_favorites, lost_pet_reports, animal_public_profiles i promo_banners pod vlasničkim RLS-om.
 * Org izolaciju (A ne vidi B, fail-closed bez konteksta) već dokazuje generisani TenantIsolationSuiteTest;
 * ovdje se dokazuje ono specifično: vlasnik vidi i piše samo svoje, nikad tuđe ni u istoj ambulanti.
 */
class MobileFeaturesRlsTest extends TestCase
{
    use UsesRlsRole;

    private int $orgA;

    private int $orgB;

    private int $ownerA;

    private int $ownerA2;

    private int $ownerB;

    private int $petA;

    private int $petA2;

    private int $petB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->orgA = Organization::factory()->create()->id;
        $this->orgB = Organization::factory()->create()->id;

        $this->asOwnerWithoutFks(function () {
            $owner = fn (int $org) => TenantRowFactory::insert('owners', ['organization_id' => $org, 'deleted_at' => null]);
            $pet = fn (int $org, int $owner) => TenantRowFactory::insert('animals', ['organization_id' => $org, 'owner_id' => $owner, 'deleted_at' => null]);
            $this->ownerA = (int) $owner($this->orgA);
            $this->ownerA2 = (int) $owner($this->orgA);
            $this->ownerB = (int) $owner($this->orgB);
            $this->petA = (int) $pet($this->orgA, $this->ownerA);
            $this->petA2 = (int) $pet($this->orgA, $this->ownerA2);
            $this->petB = (int) $pet($this->orgB, $this->ownerB);
        });

        $this->actAsAppRole();
        $this->setDbContext(null);
    }

    private function asOwnerContext(int $ownerId): void
    {
        DB::statement("select set_config('app.current_owner_id', ?, false)", [(string) $ownerId]);
    }

    /** @param  array<string, mixed>  $row */
    private function insert(string $table, array $row): int
    {
        return (int) $this->asOwnerWithoutFks(fn () => TenantRowFactory::insert($table, $row));
    }

    private function assertDenied(callable $write, string $message): void
    {
        try {
            DB::transaction($write);
        } catch (QueryException) {
            $this->addToAssertionCount(1);

            return;
        }
        $this->fail($message);
    }

    #[Test]
    public function favoritesAreVisibleAndWritableOnlyByTheirOwner(): void
    {
        $mine = $this->insert('owner_favorites', ['organization_id' => $this->orgA, 'owner_id' => $this->ownerA, 'target_organization_id' => $this->orgB, 'practitioner_id' => null]);
        $theirs = $this->insert('owner_favorites', ['organization_id' => $this->orgA, 'owner_id' => $this->ownerA2, 'target_organization_id' => $this->orgB, 'practitioner_id' => null]);

        $this->asOwnerContext($this->ownerA);
        $this->assertSame([$mine], DB::table('owner_favorites')->pluck('id')->map(fn ($i) => (int) $i)->all());
        $this->assertSame(0, DB::table('owner_favorites')->where('id', $theirs)->delete());
        $this->assertSame(1, DB::table('owner_favorites')->where('id', $mine)->delete());

        $this->assertDenied(fn () => DB::table('owner_favorites')->insert(['organization_id' => $this->orgA, 'owner_id' => $this->ownerA2, 'target_organization_id' => $this->orgB, 'created_at' => now(), 'updated_at' => now()]), 'insert for another owner');
        $this->assertDenied(fn () => DB::table('owner_favorites')->insert(['organization_id' => $this->orgB, 'owner_id' => $this->ownerA, 'target_organization_id' => $this->orgB, 'created_at' => now(), 'updated_at' => now()]), 'insert into another organization');
    }

    #[Test]
    public function aLostPetReportCanOnlyBeCreatedForTheOwnersOwnAnimalAndNeverEditedByAnotherOwner(): void
    {
        $base = fn (int $org, int $owner, int $pet) => ['organization_id' => $org, 'owner_id' => $owner, 'animal_id' => $pet, 'public_id' => (string) Str::uuid(), 'status' => 'active', 'created_at' => now(), 'updated_at' => now()];
        $mine = $this->insert('lost_pet_reports', $base($this->orgA, $this->ownerA, $this->petA));
        $theirs = $this->insert('lost_pet_reports', $base($this->orgA, $this->ownerA2, $this->petA2));

        $this->asOwnerContext($this->ownerA);
        $this->assertSame([$mine], DB::table('lost_pet_reports')->pluck('id')->map(fn ($i) => (int) $i)->all());
        $this->assertSame(0, DB::table('lost_pet_reports')->where('id', $theirs)->update(['status' => 'closed']));
        $this->assertSame(1, DB::table('lost_pet_reports')->where('id', $mine)->update(['status' => 'found']));

        $this->assertDenied(fn () => DB::table('lost_pet_reports')->insert($base($this->orgA, $this->ownerA, $this->petA2)), "report for another owner's animal");
        $this->assertDenied(fn () => DB::table('lost_pet_reports')->insert($base($this->orgA, $this->ownerA2, $this->petA2)), 'report as another owner');
        $this->assertDenied(fn () => DB::table('lost_pet_reports')->insert($base($this->orgB, $this->ownerA, $this->petB)), 'report in another organization');
        $this->assertDenied(fn () => DB::table('lost_pet_reports')->where('id', $mine)->update(['animal_id' => $this->petA2]), 'moving a report to a foreign animal');
    }

    #[Test]
    public function publicProfilesAreManagedOnlyForTheOwnersOwnAnimals(): void
    {
        $row = fn (int $org, int $owner, int $pet, string $t) => ['organization_id' => $org, 'owner_id' => $owner, 'animal_id' => $pet, 'token_hash' => hash('sha256', $t), 'token' => $t, 'is_enabled' => true, 'created_at' => now(), 'updated_at' => now()];
        $mine = $this->insert('animal_public_profiles', $row($this->orgA, $this->ownerA, $this->petA, 'a'));
        $theirs = $this->insert('animal_public_profiles', $row($this->orgA, $this->ownerA2, $this->petA2, 'b'));

        $this->asOwnerContext($this->ownerA);
        $this->assertSame([$mine], DB::table('animal_public_profiles')->pluck('id')->map(fn ($i) => (int) $i)->all());
        $this->assertSame(0, DB::table('animal_public_profiles')->where('id', $theirs)->update(['is_enabled' => false]));
        $this->assertSame(0, DB::table('animal_public_profiles')->where('id', $theirs)->delete());

        $this->assertDenied(fn () => DB::table('animal_public_profiles')->insert($row($this->orgA, $this->ownerA, $this->petA2, 'c')), "profile for another owner's animal");
        $this->assertDenied(fn () => DB::table('animal_public_profiles')->insert($row($this->orgA, $this->ownerA2, $this->petA2, 'd')), 'profile as another owner');
    }

    #[Test]
    public function anOwnerReadsOnlyActiveBannersOfTheirOwnPracticeAndNeverWritesThem(): void
    {
        $banner = fn (int $org, string $title, array $x = []) => $this->insert('promo_banners', $x + ['organization_id' => $org, 'title' => $title, 'is_active' => true, 'starts_at' => null, 'ends_at' => null]);
        $banner($this->orgA, 'Aktivan');
        $banner($this->orgA, 'Ugasen', ['is_active' => false]);
        $banner($this->orgA, 'Istekao', ['ends_at' => now()->subHour()]);
        $banner($this->orgA, 'Buduci', ['starts_at' => now()->addDay()]);
        $banner($this->orgB, 'Tudji');

        $this->asOwnerContext($this->ownerA);
        $this->assertSame(['Aktivan'], DB::table('promo_banners')->pluck('title')->all());
        $this->assertSame(0, DB::table('promo_banners')->update(['title' => 'hack']));
        $this->assertSame(0, DB::table('promo_banners')->delete());
        $this->assertDenied(fn () => DB::table('promo_banners')->insert(['organization_id' => $this->orgA, 'title' => 'x', 'created_at' => now(), 'updated_at' => now()]), 'owner banner insert');

        // bez konteksta vlasnika (i bez ambulante) nema ničega
        $this->asOwnerContext(0);
        $this->assertSame(0, DB::table('promo_banners')->count());
    }

    #[Test]
    public function staffOfOnePracticeSeeAndManageOnlyThatPracticesBanners(): void
    {
        $this->insert('promo_banners', ['organization_id' => $this->orgA, 'title' => 'A', 'is_active' => true]);
        $this->insert('promo_banners', ['organization_id' => $this->orgB, 'title' => 'B', 'is_active' => true]);

        $this->setDbContext($this->orgA);
        $this->assertSame(['A'], DB::table('promo_banners')->pluck('title')->all());
        $this->assertSame(0, DB::table('promo_banners')->where('title', 'B')->update(['title' => 'x']));
        $this->assertDenied(fn () => DB::table('promo_banners')->insert(['organization_id' => $this->orgB, 'title' => 'x', 'created_at' => now(), 'updated_at' => now()]), 'staff insert into another practice');
    }
}
