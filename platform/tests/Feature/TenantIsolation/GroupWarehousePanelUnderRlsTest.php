<?php

namespace Tests\Feature\TenantIsolation;

use App\Filament\Platform\Resources\OrganizationResource\Pages\CreateOrganization;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\TenderFixtures;
use Tests\TestCase;

/**
 * 006-tender-groups-warehouses over the real HTTP stack AS THE UNPRIVILEGED ROLE (RLS enforced):
 * group overview, warehouse-only role, calendar, and group limits in the platform panel.
 */
class GroupWarehousePanelUnderRlsTest extends TestCase
{
    use TenderFixtures, UsesRlsRole;

    private Organization $hq;

    private Organization $clinic;

    protected function setUp(): void
    {
        parent::setUp();
        config(['auth.staff_mfa.required' => false]);

        $this->hq = $this->makeHeadquarters('Centrala Test');
        $this->clinic = $this->makeUnit($this->hq, Organization::TYPE_CLINIC, 'Ambulanta Jedan');
        $owner = $this->makeOwner($this->clinic, 'tajni@example.test', 'Tajna');
        $this->makeAnimal($this->clinic, $owner, 'Povjerljivi');
    }

    private function loginAs(string $role, Organization $org): User
    {
        $user = $this->memberOf($org, $role);
        $this->actAsAppRole();
        $this->setDbContext(null);

        return $user;
    }

    #[Test]
    public function headquartersAdminSeesUnitAggregatesButNoUnitPersonalData(): void
    {
        $admin = $this->asOwner(fn () => $this->memberOf($this->hq, 'org_admin'));
        $this->actAsAppRole();
        $this->setDbContext(null);

        $html = $this->actingAs($admin)->get('/practice/group')->assertOk()->getContent();

        $this->assertStringContainsString('Ambulanta Jedan', $html);
        $this->assertStringNotContainsString('Povjerljivi', $html);
        $this->assertStringNotContainsString('tajni@example.test', $html);

        // the same headquarters admin cannot open the unit's patient list
        $this->actingAs($admin)->get('/practice/animals')->assertOk();
        $this->assertStringNotContainsString('Povjerljivi', $this->actingAs($admin)->get('/practice/animals')->getContent());
    }

    #[Test]
    public function aUnitAdminCannotOpenTheGroupOverview(): void
    {
        $admin = $this->asOwner(fn () => $this->memberOf($this->clinic, 'org_admin'));
        $this->actAsAppRole();
        $this->setDbContext(null);

        $this->actingAs($admin)->get('/practice/group')->assertForbidden();
    }

    #[Test]
    public function theCentralWarehouseRoleReachesStockPagesAndNothingClinical(): void
    {
        $user = $this->asOwner(fn () => $this->memberOf($this->hq, 'central_warehouse'));
        $this->actAsAppRole();
        $this->setDbContext(null);

        $this->actingAs($user)->get('/practice/warehouses')->assertOk();
        $this->actingAs($user)->get('/practice/stock-transfer')->assertOk();
        $this->actingAs($user)->get('/practice/stock-movements')->assertOk();
        $this->actingAs($user)->get('/practice/inventory-items')->assertOk();
        $this->actingAs($user)->get('/practice/animals')->assertForbidden();
        $this->actingAs($user)->get('/practice/owners')->assertForbidden();
        $this->actingAs($user)->get('/practice/encounters')->assertForbidden();
        $this->actingAs($user)->get('/practice/calendar')->assertForbidden();
    }

    #[Test]
    public function staffOpenTheCalendarUnderRls(): void
    {
        $vet = $this->asOwner(fn () => $this->memberOf($this->clinic, 'vet'));
        $this->actAsAppRole();
        $this->setDbContext(null);

        $this->actingAs($vet)->get('/practice/calendar')->assertOk()->assertSee('data-testid="calendar-grid"', false);
    }

    #[Test]
    public function platformAdminCannotExceedTheGroupLimitThroughThePanel(): void
    {
        $admin = $this->asOwner(function () {
            $admin = $this->makeUser('platform@example.test');
            $roleId = DB::table('roles')->where('key', 'platform_admin')->value('id') ?? DB::table('roles')->insertGetId(['key' => 'platform_admin', 'name' => 'Platform admin', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('user_roles')->insert(['user_id' => $admin->id, 'role_id' => $roleId]);
            foreach (range(1, 5) as $i) {
                $this->makeUnit($this->hq, Organization::TYPE_PHARMACY, "Apoteka {$i}");
            }

            return $admin;
        });
        $this->actAsAppRole();
        $this->setDbContext(null);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('platform'));
        app(TenantContext::class)->markPlatformAdmin();

        Livewire::test(CreateOrganization::class)
            ->fillForm(['name' => 'Apoteka 6', 'slug' => 'apoteka-6', 'organization_type' => 'pharmacy', 'parent_id' => $this->hq->id, 'status' => 'active'])
            ->call('create');

        $this->assertSame(0, (int) $this->asOwner(fn () => Organization::query()->where('slug', 'apoteka-6')->count()), 'the sixth pharmacy was refused');
    }
}
