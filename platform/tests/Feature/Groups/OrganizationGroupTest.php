<?php

namespace Tests\Feature\Groups;

use App\Domain\Groups\GroupRuleViolation;
use App\Domain\Groups\OrganizationGroupService;
use App\Models\Organization;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\TenderFixtures;
use Tests\TestCase;

class OrganizationGroupTest extends TestCase
{
    use TenderFixtures;

    #[Test]
    public function headquartersGetsUpToFivePharmaciesAndTwentyClinics(): void
    {
        $hq = $this->makeHeadquarters();

        foreach (range(1, 5) as $i) {
            $this->makeUnit($hq, Organization::TYPE_PHARMACY, "Apoteka {$i}");
        }
        foreach (range(1, 20) as $i) {
            $this->makeUnit($hq, Organization::TYPE_CLINIC, "Ambulanta {$i}");
        }

        $this->assertSame(25, Organization::query()->where('parent_id', $hq->id)->count());

        try {
            $this->makeUnit($hq, Organization::TYPE_PHARMACY, 'Apoteka 6');
            $this->fail('A sixth pharmacy must be rejected');
        } catch (GroupRuleViolation $e) {
            $this->assertStringContainsString('5', $e->getMessage());
        }

        $this->expectException(GroupRuleViolation::class);
        $this->makeUnit($hq, Organization::TYPE_CLINIC, 'Ambulanta 21');
    }

    #[Test]
    public function limitsAreCountedPerHeadquartersAndSoftDeletedUnitsFreeTheirSlot(): void
    {
        $a = $this->makeHeadquarters('A');
        $b = $this->makeHeadquarters('B');
        $units = [];
        foreach (range(1, 5) as $i) {
            $units[] = $this->makeUnit($a, Organization::TYPE_PHARMACY, "A-{$i}");
        }

        // the other group is unaffected by A being full
        $this->makeUnit($b, Organization::TYPE_PHARMACY, 'B-1');

        $units[0]->delete();
        $replacement = $this->makeUnit($a, Organization::TYPE_PHARMACY, 'A-6');
        $this->assertSame($a->id, $replacement->parent_id);
    }

    #[Test]
    public function aUnitMustHangUnderAHeadquarters(): void
    {
        $standalone = $this->makeOrg('Samostalna');
        $hq = $this->makeHeadquarters();
        $clinic = $this->makeUnit($hq, Organization::TYPE_CLINIC, 'Ambulanta');

        foreach ([null, $standalone->id, $clinic->id] as $parent) {
            try {
                app(OrganizationGroupService::class)->assign($this->makeOrg('X'.uniqid()), Organization::TYPE_PHARMACY, $parent);
                $this->fail('A unit under a non-headquarters parent must be rejected');
            } catch (GroupRuleViolation) {
                $this->addToAssertionCount(1);
            }
        }
    }

    #[Test]
    public function aHeadquartersWithUnitsCannotBeDemotedOrDeleted(): void
    {
        $hq = $this->makeHeadquarters();
        $this->makeUnit($hq, Organization::TYPE_CLINIC);

        try {
            app(OrganizationGroupService::class)->assign($hq->fresh(), Organization::TYPE_STANDALONE, null);
            $this->fail('demotion must be rejected');
        } catch (GroupRuleViolation) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(GroupRuleViolation::class);
        $hq->fresh()->delete();
    }

    #[Test]
    public function aDirectSaveOfAnOverLimitUnitIsBlockedToo(): void
    {
        $hq = $this->makeHeadquarters();
        foreach (range(1, 5) as $i) {
            $this->makeUnit($hq, Organization::TYPE_PHARMACY, "P{$i}");
        }

        $this->expectException(GroupRuleViolation::class);
        Organization::forceCreate(['name' => 'P6', 'slug' => 'p6-'.uniqid(), 'status' => 'active', 'organization_type' => 'pharmacy', 'parent_id' => $hq->id]);
    }

    #[Test]
    public function theDatabaseRejectsMalformedGroupShapes(): void
    {
        $hq = $this->makeHeadquarters();

        $insert = fn (array $row) => DB::table('organizations')->insert($row + ['name' => 'x', 'slug' => 'x-'.uniqid(), 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);

        foreach ([
            ['organization_type' => 'headquarters', 'parent_id' => $hq->id],   // headquarters never has a parent
            ['organization_type' => 'pharmacy', 'parent_id' => null],          // a unit always has one
            ['organization_type' => 'franchise', 'parent_id' => null],         // unknown type
        ] as $row) {
            try {
                DB::transaction(fn () => $insert($row));
                $this->fail('malformed row accepted: '.json_encode($row));
            } catch (QueryException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    #[Test]
    public function existingStandaloneOrganizationsKeepWorkingUnchanged(): void
    {
        $org = $this->makeOrg('Stara');
        $this->assertSame('standalone', $org->fresh()->organization_type);

        $org->update(['name' => 'Stara ordinacija']);
        $this->assertSame('Stara ordinacija', $org->fresh()->name);
    }

    #[Test]
    public function groupChangesAreAudited(): void
    {
        $hq = $this->makeHeadquarters();
        $this->makeUnit($hq, Organization::TYPE_CLINIC);

        $events = DB::table('audit_logs')->where('event_type', 'organization.group_changed')->count();
        $this->assertSame(2, $events);
    }
}
