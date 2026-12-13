<?php

namespace Tests\Feature\Auth;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** A-07 (AUDIT S9): platform_admin has no implicit clinical access (spec 003). */
class PlatformAdminNoClinicalAccessTest extends TestCase
{
    private User $admin;

    private Organization $org;

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = Organization::factory()->create();
        $this->admin = User::factory()->create();
        $roleId = DB::table('roles')->insertGetId(['key' => 'platform_admin', 'name' => 'Platform admin', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('user_roles')->insert(['user_id' => $this->admin->id, 'role_id' => $roleId]);
    }

    #[Test]
    public function noGlobalGateBeforeCallbackExists(): void
    {
        $gate = app(GateContract::class);
        $callbacks = (new \ReflectionProperty($gate, 'beforeCallbacks'))->getValue($gate);

        // Callbacks registered by packages may exist; none of OURS may.
        $this->assertIsArray($callbacks);
        foreach ($callbacks as $callback) {
            $file = (new \ReflectionFunction($callback))->getFileName();
            $this->assertStringNotContainsString('/app/Providers/', (string) $file, 'a Gate::before in app code would again hand platform_admin everything');
        }
    }

    #[Test]
    public function platformAdminIsDeniedClinicalAbilitiesInAnOrganizationTheyDoNotBelongTo(): void
    {
        $encounter = (object) ['organization' => $this->org, 'organization_id' => $this->org->id];

        $this->assertTrue($this->admin->hasRole('platform_admin'));
        $this->assertTrue(Gate::forUser($this->admin)->allows('platform.access'), 'explicit platform ability is kept');
        $this->assertFalse(Gate::forUser($this->admin)->allows('encounter.view', $encounter));
        $this->assertFalse(Gate::forUser($this->admin)->allows('animal.view', $encounter));
        $this->assertFalse(Gate::forUser($this->admin)->allows('owner.manage', $encounter));
    }

    #[Test]
    public function legacyCanSignatureDoesNotShortCircuitForPlatformAdmin(): void
    {
        $this->assertFalse($this->admin->can('view', 'clinical_record'));
        $this->assertFalse($this->admin->can('create', 'encounter'));
    }
}
