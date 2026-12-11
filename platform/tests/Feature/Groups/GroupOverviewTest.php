<?php

namespace Tests\Feature\Groups;

use App\Domain\Groups\GroupOverviewService;
use App\Filament\Practice\Pages\GroupOverview;
use App\Models\Organization;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\TenderFixtures;
use Tests\TestCase;

class GroupOverviewTest extends TestCase
{
    use TenderFixtures, UsesRlsRole;

    private function range(): array
    {
        return [CarbonImmutable::now()->startOfMonth(), CarbonImmutable::now()->endOfMonth()];
    }

    #[Test]
    public function headquartersAdminSeesAggregatesOfOwnUnitsOnly(): void
    {
        $hq = $this->makeHeadquarters('Centrala A');
        $clinic = $this->makeUnit($hq, Organization::TYPE_CLINIC, 'Ambulanta A1');
        $pharmacy = $this->makeUnit($hq, Organization::TYPE_PHARMACY, 'Apoteka A1');
        $otherHq = $this->makeHeadquarters('Centrala B');
        $this->makeUnit($otherHq, Organization::TYPE_CLINIC, 'Ambulanta B1');

        $owner = $this->makeOwner($clinic, 'v@example.test');
        $animal = $this->makeAnimal($clinic, $owner);
        $this->makeAppointment($clinic, $owner, $animal, 'completed', now());
        $this->makeAppointment($clinic, $owner, $animal, 'no_show', now());
        $this->makeAppointment($clinic, $owner, $animal, 'slot_exceeded', now());

        $admin = $this->memberOf($hq, 'org_admin');
        $this->actAsMember($admin, $hq);

        [$from, $to] = $this->range();
        $rows = app(GroupOverviewService::class)->overview($admin, $hq, $from, $to);

        $this->assertSame(['Ambulanta A1', 'Apoteka A1'], array_column($rows, 'name'));
        $this->assertSame(3, $rows[0]['appointments_total']);
        $this->assertSame(1, $rows[0]['appointments_by_status']['slot_exceeded']);
        $this->assertSame(0, $rows[1]['appointments_total']);
        $this->assertNotContains('Ambulanta B1', array_column($rows, 'name'));
        $this->assertSame($pharmacy->id, $rows[1]['id']);
    }

    #[Test]
    public function theOverviewCarriesOnlyAnAllowListOfAggregateKeysNoPersonalData(): void
    {
        $hq = $this->makeHeadquarters();
        $clinic = $this->makeUnit($hq, Organization::TYPE_CLINIC, 'Ambulanta');
        $owner = $this->makeOwner($clinic, 'privatni@example.test', 'Tajna');
        $this->makeAppointment($clinic, $owner, $this->makeAnimal($clinic, $owner, 'Reks'), 'confirmed', now());

        $admin = $this->memberOf($hq, 'group_admin');
        $this->actAsMember($admin, $hq);
        [$from, $to] = $this->range();
        $rows = app(GroupOverviewService::class)->overview($admin, $hq, $from, $to);

        $this->assertEqualsCanonicalizing(
            ['id', 'name', 'type', 'city', 'status', 'appointments_total', 'appointments_by_status', 'active_practitioners', 'warehouses', 'batches_expiring', 'batches_expired_in_stock'],
            array_keys($rows[0]),
        );
        $json = json_encode($rows);
        $this->assertStringNotContainsString('privatni@example.test', (string) $json);
        $this->assertStringNotContainsString('Tajna', (string) $json);
        $this->assertStringNotContainsString('Reks', (string) $json);
    }

    #[Test]
    public function unitStaffAndOtherGroupsAreDenied(): void
    {
        $hq = $this->makeHeadquarters('Centrala A');
        $clinic = $this->makeUnit($hq, Organization::TYPE_CLINIC, 'Ambulanta A1');
        $otherHq = $this->makeHeadquarters('Centrala B');
        [$from, $to] = $this->range();

        // org_admin of a CLINIC (not a headquarters) has no group overview
        $clinicAdmin = $this->memberOf($clinic, 'org_admin');
        $this->actAsMember($clinicAdmin, $clinic);
        try {
            app(GroupOverviewService::class)->overview($clinicAdmin, $clinic, $from, $to);
            $this->fail('unit admin must be denied');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        // a veterinarian of the headquarters is denied (role)
        $vet = $this->memberOf($hq, 'vet');
        $this->actAsMember($vet, $hq);
        try {
            app(GroupOverviewService::class)->overview($vet, $hq, $from, $to);
            $this->fail('vet must be denied');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        // admin of headquarters B may not ask for headquarters A's units (tenant is B)
        $adminB = $this->memberOf($otherHq, 'org_admin');
        $this->actAsMember($adminB, $otherHq);
        $this->expectException(AuthorizationException::class);
        app(GroupOverviewService::class)->overview($adminB, $hq, $from, $to);
    }

    #[Test]
    public function headquartersContextStillCannotReadUnitClinicalRowsThroughRls(): void
    {
        $hq = $this->makeHeadquarters();
        $clinic = $this->makeUnit($hq, Organization::TYPE_CLINIC, 'Ambulanta');
        $owner = $this->makeOwner($clinic, 'o@example.test');
        $this->makeAnimal($clinic, $owner);

        $this->actAsAppRole();
        $this->setDbContext($hq->id);

        $this->assertSame(0, DB::table('animals')->count(), 'headquarters must not read unit animals');
        $this->assertSame(0, DB::table('owners')->count(), 'headquarters must not read unit owners');
        $this->assertSame(0, DB::table('appointments')->count(), 'headquarters must not read unit appointments');

        $this->setDbContext($clinic->id);
        $this->assertSame(1, DB::table('animals')->count(), 'the unit still reads its own rows');
    }

    #[Test]
    public function viewingTheOverviewIsAudited(): void
    {
        $hq = $this->makeHeadquarters();
        $this->makeUnit($hq, Organization::TYPE_CLINIC);
        $admin = $this->memberOf($hq, 'org_admin');
        $this->actAsMember($admin, $hq);
        [$from, $to] = $this->range();

        app(GroupOverviewService::class)->overview($admin, $hq, $from, $to);

        $this->assertSame(1, DB::table('audit_logs')->where('event_type', 'group.overview_viewed')->where('organization_id', $hq->id)->count());
    }

    #[Test]
    public function thePageIsOpenOnlyForHeadquartersAdmins(): void
    {
        $hq = $this->makeHeadquarters();
        $clinic = $this->makeUnit($hq, Organization::TYPE_CLINIC);

        $this->actAsMember($this->memberOf($hq, 'org_admin'), $hq);
        $this->assertTrue(GroupOverview::canAccess());

        $this->actAsMember($this->memberOf($hq, 'reception'), $hq);
        $this->assertFalse(GroupOverview::canAccess());

        $this->actAsMember($this->memberOf($clinic, 'org_admin'), $clinic);
        $this->assertFalse(GroupOverview::canAccess());
    }
}
