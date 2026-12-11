<?php

namespace Tests\Support;

use App\Domain\Groups\OrganizationGroupService;
use App\Models\InventoryItem;
use App\Models\Organization;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;

/** Sintetički podaci za grupaciju, skladišta i kalendar (006-tender-groups-warehouses). */
trait TenderFixtures
{
    use PortFixtures;

    protected function makeHeadquarters(string $name = 'Centrala'): Organization
    {
        return app(OrganizationGroupService::class)->assign($this->makeOrg($name), Organization::TYPE_HEADQUARTERS, null);
    }

    protected function makeUnit(Organization $headquarters, string $type, string $name = 'Jedinica'): Organization
    {
        return app(OrganizationGroupService::class)->assign($this->makeOrg($name), $type, $headquarters->id);
    }

    protected function memberOf(Organization $org, ?string $role, ?string $email = null): User
    {
        $user = $this->makeUser($email ?? 'u'.$org->id.($role ?? 'none').uniqid().'@example.test');
        DB::table('user_organizations')->insert(['user_id' => $user->id, 'organization_id' => $org->id, 'is_default' => true, 'joined_at' => now()]);

        if ($role !== null) {
            $roleId = DB::table('roles')->where('key', $role)->value('id')
                ?? DB::table('roles')->insertGetId(['key' => $role, 'name' => $role, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('user_roles')->insert(['user_id' => $user->id, 'organization_id' => $org->id, 'role_id' => $roleId]);
        }

        return $user;
    }

    protected function actAsMember(User $user, Organization $org): void
    {
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('practice'));
        app(TenantContext::class)->setTenant($org);
    }

    protected function makeWarehouse(Organization $org, string $code, string $kind = 'unit', bool $default = false): Warehouse
    {
        return Warehouse::forceCreate(['organization_id' => $org->id, 'name' => "Skladište {$code}", 'code' => $code, 'kind' => $kind, 'is_default' => $default, 'is_active' => true]);
    }

    protected function makeItem(Organization $org, string $code = 'MED-1'): InventoryItem
    {
        return InventoryItem::forceCreate(['organization_id' => $org->id, 'code' => $code, 'name' => 'Antibiotik '.$code, 'type' => 'medication', 'default_unit' => 'pcs', 'is_active' => true]);
    }
}
