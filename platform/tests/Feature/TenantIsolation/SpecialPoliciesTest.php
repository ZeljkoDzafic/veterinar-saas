<?php

namespace Tests\Feature\TenantIsolation;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\TenantRowFactory;
use Tests\TestCase;

/** B-04: tables whose policy intentionally differs from plain "organization_id = current". */
class SpecialPoliciesTest extends TestCase
{
    use UsesRlsRole;

    private int $a;

    private int $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->a = Organization::factory()->create()->id;
        $this->b = Organization::factory()->create()->id;
    }

    #[Test]
    public function routedOrganizationCanSeeAndUpdateAPublicEmergencyCaseOthersCannot(): void
    {
        $caseId = $this->asOwnerWithoutFks(fn () => TenantRowFactory::insert('emergency_cases', [
            'organization_id' => null, 'routed_to_organization_id' => $this->a,
        ]));
        $this->actAsAppRole();

        $this->setDbContext($this->a);
        $this->assertSame(1, DB::table('emergency_cases')->where('id', $caseId)->count());
        $this->assertSame(1, DB::table('emergency_cases')->where('id', $caseId)->update(['status' => 'accepted']));

        $this->setDbContext($this->b);
        $this->assertSame(0, DB::table('emergency_cases')->where('id', $caseId)->count());
        $this->assertSame(0, DB::table('emergency_cases')->where('id', $caseId)->update(['status' => 'cancelled']));

        $this->setDbContext(null);
        $this->assertSame(0, DB::table('emergency_cases')->count());
    }

    #[Test]
    public function targetOrganizationMayReadButNotWriteADataSharingRequest(): void
    {
        $id = $this->asOwnerWithoutFks(fn () => TenantRowFactory::insert('data_sharing_requests', [
            'organization_id' => $this->a, 'target_organization_id' => $this->b,
        ]));
        $this->actAsAppRole();

        $this->setDbContext($this->b);
        $this->assertSame(1, DB::table('data_sharing_requests')->where('id', $id)->count(), 'target may read');
        $this->assertSame(0, DB::table('data_sharing_requests')->where('id', $id)->update(['organization_id' => $this->b]), 'target may not write');
        $this->assertSame(0, DB::table('data_sharing_requests')->where('id', $id)->delete());

        $this->setDbContext($this->a);
        $this->assertSame(1, DB::table('data_sharing_requests')->where('id', $id)->count());
    }

    #[Test]
    public function sharedNotificationTemplatesAreReadableButNotWritableByTenants(): void
    {
        $id = $this->asOwnerWithoutFks(fn () => TenantRowFactory::insert('notification_templates', ['organization_id' => null]));
        $this->actAsAppRole();

        $this->setDbContext($this->a);
        $this->assertSame(1, DB::table('notification_templates')->where('id', $id)->count());
        $this->assertSame(0, DB::table('notification_templates')->where('id', $id)->update(['organization_id' => $this->a]));
        $this->setDbContext($this->b);
        $this->assertSame(1, DB::table('notification_templates')->where('id', $id)->count());
    }

    #[Test]
    public function usersAreVisibleOnlyToThemselvesAndTheirOrganizationColleagues(): void
    {
        [$ua, $ua2, $ub] = $this->asOwner(function () {
            $users = [User::factory()->create(), User::factory()->create(), User::factory()->create()];
            foreach ([[0, $this->a], [1, $this->a], [2, $this->b]] as [$i, $org]) {
                DB::table('user_organizations')->insert(['user_id' => $users[$i]->id, 'organization_id' => $org, 'is_default' => true, 'joined_at' => now()]);
            }

            return array_map(fn ($u) => $u->id, $users);
        });
        $this->actAsAppRole();

        $this->setDbContext($this->a, $ua);
        $this->assertEqualsCanonicalizing([$ua, $ua2], DB::table('users')->pluck('id')->map(fn ($v) => (int) $v)->all());
        $this->assertSame(0, DB::table('users')->where('id', $ub)->update(['first_name' => 'Hacked']));

        $this->setDbContext(null);
        $this->assertSame(0, DB::table('users')->count(), 'no context, no identity rows');

        $this->setDbContext(null, $ub);
        $this->assertSame([$ub], DB::table('users')->pluck('id')->map(fn ($v) => (int) $v)->all(), 'a user always sees themselves');
    }

    #[Test]
    public function auditRowsAreReadablePerOrganizationOnly(): void
    {
        $this->asOwnerWithoutFks(function () {
            TenantRowFactory::insert('audit_logs', ['organization_id' => $this->a]);
            TenantRowFactory::insert('audit_logs', ['organization_id' => $this->b]);
            TenantRowFactory::insert('audit_logs', ['organization_id' => null]);
        });
        $this->actAsAppRole();

        $this->setDbContext($this->a);
        $this->assertSame([$this->a], DB::table('audit_logs')->pluck('organization_id')->map(fn ($v) => (int) $v)->all(), 'platform rows (NULL org) are not tenant-readable');
    }
}
