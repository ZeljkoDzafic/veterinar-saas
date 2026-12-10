<?php

namespace Tests\Feature\Filament;

use App\Domain\Integration\ApiKeyService;
use App\Filament\Practice\Pages\ApiKeys;
use App\Models\ApiKey;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

class ApiKeysPageTest extends TestCase
{
    use PortFixtures;

    private function memberOf(Organization $org, ?string $role): User
    {
        $user = $this->makeUser('u'.$org->id.($role ?? 'none').'@example.test');
        DB::table('user_organizations')->insert(['user_id' => $user->id, 'organization_id' => $org->id, 'is_default' => true, 'joined_at' => now()]);

        if ($role !== null) {
            $roleId = DB::table('roles')->where('key', $role)->value('id') ?? DB::table('roles')->insertGetId(['key' => $role, 'name' => $role, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('user_roles')->insert(['user_id' => $user->id, 'organization_id' => $org->id, 'role_id' => $roleId]);
        }

        return $user;
    }

    private function actAs(User $user, Organization $org): void
    {
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('practice'));
        app(TenantContext::class)->setTenant($org);
    }

    #[Test]
    public function onlyAnOrgAdminCanOpenThePage(): void
    {
        $org = $this->makeOrg('A');

        $this->actAs($this->memberOf($org, 'reception'), $org);
        $this->assertFalse(ApiKeys::canAccess());

        $this->actAs($this->memberOf($org, 'org_admin'), $org);
        $this->assertTrue(ApiKeys::canAccess());
    }

    #[Test]
    public function adminIssuesRotatesAndRevokesAndSecretIsShownOnlyOnce(): void
    {
        $org = $this->makeOrg('A');
        $this->actAs($this->memberOf($org, 'org_admin'), $org);

        $component = Livewire::test(ApiKeys::class)
            ->set('name', 'Knjigovodstvo')
            ->set('scopes', ['appointments:read'])
            ->call('issue')
            ->assertSee('mvk.'.$org->id.'.');

        $key = ApiKey::query()->firstOrFail();
        $secret = $component->get('newSecret');
        $this->assertSame($org->id, $key->organization_id);

        $component->call('rotate', $key->id);
        $this->assertSame(2, ApiKey::query()->count());

        $component->call('revoke', $key->id);
        $this->assertNotNull($key->fresh()->revoked_at);
        $this->assertStringNotContainsString(substr($secret, strrpos($secret, '.') + 1), json_encode(DB::table('api_keys')->get()));
    }

    #[Test]
    public function adminOfAnotherPracticeCannotTouchTheKey(): void
    {
        $orgA = $this->makeOrg('A');
        $orgB = $this->makeOrg('B');
        $this->actAs($this->memberOf($orgA, 'org_admin'), $orgA);
        $key = app(ApiKeyService::class)->issue($orgA->id, 'x', ['practice:read'])['key'];

        $this->actAs($this->memberOf($orgB, 'org_admin'), $orgB);

        $this->expectException(ModelNotFoundException::class);
        Livewire::test(ApiKeys::class)->call('revoke', $key->id);
    }
}
