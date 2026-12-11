<?php

namespace Tests\Feature\Filament;

use App\Filament\Practice\Pages\SharedRecords;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

class SharedRecordsPageTest extends TestCase
{
    use PortFixtures;

    #[Test]
    public function onlyClinicalRolesOfTheRecipientCanOpenAndSeeShares(): void
    {
        $org = $this->makeOrg('Primalac UI');
        $as = function (string $role) use ($org): User {
            $u = $this->makeUser($role.'-sr@example.test');
            DB::table('user_organizations')->insert(['user_id' => $u->id, 'organization_id' => $org->id, 'is_default' => true, 'joined_at' => now()]);
            $rid = DB::table('roles')->where('key', $role)->value('id') ?? DB::table('roles')->insertGetId(['key' => $role, 'name' => $role, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('user_roles')->insert(['user_id' => $u->id, 'organization_id' => $org->id, 'role_id' => $rid]);

            return $u;
        };
        Filament::setCurrentPanel(Filament::getPanel('practice'));
        app(TenantContext::class)->setTenant($org);

        $this->actingAs($as('reception'));
        $this->assertFalse(SharedRecords::canAccess());

        $this->actingAs($as('veterinarian'));
        $this->assertTrue(SharedRecords::canAccess());
        Livewire::test(SharedRecords::class)->assertSee('Nema podijeljenih kartona.');
    }
}
