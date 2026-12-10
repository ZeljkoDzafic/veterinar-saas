<?php

namespace Tests\Feature\TenantIsolation;

use App\Http\Middleware\EnsureOrganizationAccess;
use App\Http\Middleware\EnsureTenantContext;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\TestCase;

class RlsTenantIsolationTest extends TestCase
{
    use UsesRlsRole;

    protected int $orgAId;

    protected int $orgBId;

    protected User $userA;

    protected function setUp(): void
    {
        parent::setUp();

        $mig = config('database.migration_connection') ?: config('database.default');

        $orgCols = [
            'name' => 'Org A', 'slug' => 'org-a', 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ];
        $this->orgAId = (int) DB::connection($mig)->table('organizations')->insertGetId($orgCols);
        $orgCols['name'] = 'Org B';
        $orgCols['slug'] = 'org-b';
        $this->orgBId = (int) DB::connection($mig)->table('organizations')->insertGetId($orgCols);

        $userAId = (int) DB::connection($mig)->table('users')->insertGetId([
            'first_name' => 'A', 'last_name' => 'User', 'email' => 'a@example.test', 'password' => bcrypt('password'), 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $userBId = (int) DB::connection($mig)->table('users')->insertGetId([
            'first_name' => 'B', 'last_name' => 'User', 'email' => 'b@example.test', 'password' => bcrypt('password'), 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::connection($mig)->table('user_organizations')->insert([
            ['user_id' => $userAId, 'organization_id' => $this->orgAId, 'is_default' => true, 'joined_at' => now()],
            ['user_id' => $userBId, 'organization_id' => $this->orgBId, 'is_default' => true, 'joined_at' => now()],
        ]);

        $this->userA = User::on($mig)->findOrFail($userAId);

        // From here on every statement runs as the unprivileged runtime role: RLS is in force.
        $this->actAsAppRole();
    }

    protected function makeOwner(int $orgId, string $name): int
    {
        return (int) $this->asOwner(fn () => DB::table('owners')->insertGetId([
            'organization_id' => $orgId,
            'first_name' => $name,
            'last_name' => 'Test',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    }

    #[Test]
    public function tenantACannotReadOrMutateOwnerFromTenantB(): void
    {
        $ownerA = $this->makeOwner($this->orgAId, 'Ana');
        $ownerB = $this->makeOwner($this->orgBId, 'Boris');

        $this->actingAs($this->userA);
        $orgA = new Organization;
        $orgA->forceFill(['id' => $this->orgAId]);
        $orgA->exists = true;
        app(TenantContext::class)->setTenant($orgA);
        app(TenantContext::class)->applyToDatabase();

        $this->assertSame([$ownerA], Owner::query()->pluck('id')->map(fn ($v) => (int) $v)->all());
        $this->assertNull(Owner::query()->find($ownerB));

        $this->assertSame(0, Owner::query()->whereKey($ownerB)->update(['first_name' => 'Hacked']));

        $this->assertSame('Boris', $this->asOwner(fn () => DB::table('owners')->where('id', $ownerB)->value('first_name')));

        $this->assertSame(0, Owner::query()->whereKey($ownerB)->delete());
        $this->assertNotNull($this->asOwner(fn () => DB::table('owners')->where('id', $ownerB)->first()));
    }

    #[Test]
    public function missingTenantContextFailsClosedForTenantReads(): void
    {
        $this->makeOwner($this->orgAId, 'Ana');
        $this->makeOwner($this->orgBId, 'Boris');

        $this->actingAs($this->userA);
        app(TenantContext::class)->clearDatabaseContext();

        $this->assertCount(0, Owner::withoutGlobalScopes()->get());
        $this->assertSame('0', DB::selectOne("select current_setting('app.current_organization_id', true) as v")->v);
    }

    #[Test]
    public function rawDbInsertCannotTargetOtherTenantUnderRls(): void
    {
        $this->makeOwner($this->orgAId, 'Ana');

        $this->actingAs($this->userA);
        $orgA = new Organization;
        $orgA->forceFill(['id' => $this->orgAId]);
        $orgA->exists = true;
        app(TenantContext::class)->setTenant($orgA);
        app(TenantContext::class)->applyToDatabase();

        $thrown = false;
        try {
            DB::transaction(fn () => DB::table('owners')->insert([
                'organization_id' => $this->orgBId,
                'first_name' => 'Cross',
                'last_name' => 'Tenant',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        } catch (\Throwable $e) {
            $thrown = true;
        }

        $this->assertTrue($thrown, 'Cross-tenant insert mora biti blokiran RLS politikom.');

        $mig = config('database.migration_connection') ?: config('database.default');
        $this->assertSame(0, $this->asOwner(fn () => DB::table('owners')->where('organization_id', $this->orgBId)->where('first_name', 'Cross')->count()));
    }

    #[Test]
    public function auditLogsAreAppendOnly(): void
    {
        $this->actingAs($this->userA);
        $orgA = new Organization;
        $orgA->forceFill(['id' => $this->orgAId]);
        $orgA->exists = true;
        app(TenantContext::class)->setTenant($orgA);
        app(TenantContext::class)->applyToDatabase();

        $id = DB::table('audit_logs')->insertGetId([
            'organization_id' => $this->orgAId,
            'event_type' => 'test.created',
            'entity_type' => 'test',
            'entity_id' => 1,
            'user_id' => $this->userA->id,
            'occurred_at' => now(),
        ]);

        $this->expectException(\Throwable::class);
        DB::table('audit_logs')->where('id', $id)->update(['event_type' => 'tampered']);
    }

    #[Test]
    public function httpRequestCannotReadOrMutateOtherTenantRecords(): void
    {
        $ownerA = $this->makeOwner($this->orgAId, 'Ana');
        $ownerB = $this->makeOwner($this->orgBId, 'Boris');

        Route::middleware(['web', EnsureTenantContext::class, EnsureOrganizationAccess::class])
            ->get('/_test/tenant-owners', fn () => response()->json(Owner::query()->orderBy('id')->pluck('id')->map(fn ($v) => (int) $v)->values()));
        Route::middleware(['web', EnsureTenantContext::class, EnsureOrganizationAccess::class])
            ->patch('/_test/tenant-owners/{owner}', function (int $owner) {
                $updated = Owner::query()->whereKey($owner)->update(['first_name' => 'Hacked']);

                return response()->json(['updated' => $updated]);
            });

        $response = $this->actingAs($this->userA)->getJson('/_test/tenant-owners');
        $response->assertOk();
        $this->assertSame([$ownerA], $response->json());

        $update = $this->actingAs($this->userA)->patchJson('/_test/tenant-owners/'.$ownerB, []);
        // No cross-tenant record visible/mutable; update affects 0 rows.
        $update->assertOk();
        $this->assertSame(0, $update->json('updated'));

        $this->assertSame('Boris', $this->asOwner(fn () => DB::table('owners')->where('id', $ownerB)->value('first_name')));

        $updateOwn = $this->actingAs($this->userA)->patchJson('/_test/tenant-owners/'.$ownerA, []);
        $updateOwn->assertOk();
        $this->assertSame(1, $updateOwn->json('updated'));
    }
}
