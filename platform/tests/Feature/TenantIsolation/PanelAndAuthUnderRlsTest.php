<?php

namespace Tests\Feature\TenantIsolation;

use App\Models\Organization;
use App\Models\Owner;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\TestCase;

/**
 * End-to-end proof that the real stack works AND isolates when the app connects as the
 * unprivileged role: authentication lookup, Sanctum tokens, and the Filament practice panel.
 */
class PanelAndAuthUnderRlsTest extends TestCase
{
    use UsesRlsRole;

    private User $userA;

    private User $userB;

    private Organization $orgA;

    private Organization $orgB;

    protected function setUp(): void
    {
        parent::setUp();
        config(['auth.staff_mfa.required' => false]);

        $this->orgA = Organization::factory()->create(['name' => 'Ordinacija A']);
        $this->orgB = Organization::factory()->create(['name' => 'Ordinacija B']);
        $this->userA = User::factory()->create(['email' => 'a@example.test', 'password' => 'lozinka-123']);
        $this->userB = User::factory()->create(['email' => 'b@example.test']);
        foreach ([[$this->userA, $this->orgA], [$this->userB, $this->orgB]] as [$user, $org]) {
            DB::table('user_organizations')->insert(['user_id' => $user->id, 'organization_id' => $org->id, 'is_default' => true, 'joined_at' => now()]);
            DB::table('owners')->insert([
                'organization_id' => $org->id, 'first_name' => 'Vlasnik', 'last_name' => 'Ordinacije'.substr($org->name, -1),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->actAsAppRole();
        $this->setDbContext(null);
    }

    #[Test]
    public function credentialsLookupWorksWithoutAnyTenantContext(): void
    {
        $this->assertTrue(Auth::guard('web')->attempt(['email' => 'a@example.test', 'password' => 'lozinka-123']));
        $this->assertSame($this->userA->id, Auth::guard('web')->id());
        $this->assertFalse(Auth::guard('web')->validate(['email' => 'a@example.test', 'password' => 'pogresna']));
    }

    #[Test]
    public function sanctumBearerTokenResolvesItsUserWithoutTenantContext(): void
    {
        $token = $this->asOwner(fn () => $this->userA->createToken('t')->plainTextToken);
        Route::middleware('auth:sanctum')->get('/_test/me', fn () => response()->json(['id' => auth()->id()]));

        $this->withToken($token)->getJson('/_test/me')->assertOk()->assertJsonPath('id', $this->userA->id);
        $this->app['auth']->forgetGuards();
        $this->withToken('999|forged')->getJson('/_test/me')->assertUnauthorized();
    }

    #[Test]
    public function practicePanelShowsOnlyTheMembersOwnOrganizationsRecords(): void
    {
        $html = $this->actingAs($this->userA)->get('/practice/owners')->assertOk()->getContent();

        $this->assertStringContainsString('OrdinacijeA', $html);
        $this->assertStringNotContainsString('OrdinacijeB', $html);

        $this->flushSession();
        $htmlB = $this->actingAs($this->userB)->get('/practice/owners')->assertOk()->getContent();
        $this->assertStringContainsString('OrdinacijeB', $htmlB);
        $this->assertStringNotContainsString('OrdinacijeA', $htmlB);
    }

    #[Test]
    public function panelStillWorksAndStaysIsolatedWhenAHeaderNamesAnotherOrganization(): void
    {
        $this->actingAs($this->userA)
            ->withHeader('X-Organization-ID', (string) $this->orgB->id)
            ->get('/practice/owners')
            ->assertNotFound();
    }

    #[Test]
    public function directObjectReferenceToAnotherOrganizationsRecordIsNotFound(): void
    {
        $idA = (int) $this->asOwner(fn () => DB::table('owners')->where('organization_id', $this->orgA->id)->value('id'));
        $idB = (int) $this->asOwner(fn () => DB::table('owners')->where('organization_id', $this->orgB->id)->value('id'));

        $this->actingAs($this->userA)->get("/practice/owners/{$idA}/edit")->assertOk();
        $this->actingAs($this->userA)->get("/practice/owners/{$idB}/edit")->assertNotFound();
    }

    #[Test]
    public function userWithoutMembershipCannotEnterThePracticePanel(): void
    {
        $outsider = $this->asOwner(fn () => User::factory()->create());

        $this->actingAs($outsider)->get('/practice')->assertForbidden();
    }

    #[Test]
    public function platformAdminHasNoAccessToClinicalRowsAtTheDatabaseLevel(): void
    {
        $this->setDbContext(null, $this->userA->id, platformAdmin: true);

        $this->assertGreaterThanOrEqual(2, DB::table('organizations')->count(), 'platform scope sees organizations');
        $this->assertSame(0, DB::table('owners')->count(), 'but no patient/clinical rows');
        $this->assertSame(0, Owner::withoutGlobalScopes()->count());
    }

    #[Test]
    public function practiceDashboardRendersForAMember(): void
    {
        $this->actingAs($this->userA)->get('/practice')->assertOk();
    }

    #[Test]
    public function platformAdminSeesOrganizationsInThePlatformPanelButNoPatientData(): void
    {
        $admin = $this->asOwner(function () {
            $admin = User::factory()->create();
            $roleId = DB::table('roles')->insertGetId(['key' => 'platform_admin', 'name' => 'Platform admin', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('user_roles')->insert(['user_id' => $admin->id, 'role_id' => $roleId]);

            return $admin;
        });

        $html = $this->actingAs($admin)->get('/platform/organizations')->assertOk()->getContent();

        $this->assertStringContainsString('Ordinacija A', $html);
        $this->assertStringContainsString('Ordinacija B', $html);
        $this->assertStringNotContainsString('OrdinacijeA', $html);
    }
}
