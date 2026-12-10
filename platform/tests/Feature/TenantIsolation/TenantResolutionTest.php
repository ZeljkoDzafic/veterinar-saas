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
use Tests\TestCase;

/** A-01 (AUDIT S2): the tenant comes from the authenticated membership, never from the client. */
class TenantResolutionTest extends TestCase
{
    private Organization $orgA;

    private Organization $orgB;

    private User $userA;

    private User $userB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->orgA = Organization::factory()->create(['name' => 'Org A']);
        $this->orgB = Organization::factory()->create(['name' => 'Org B']);
        $this->userA = User::factory()->create();
        $this->userB = User::factory()->create();
        $this->attach($this->userA, $this->orgA);
        $this->attach($this->userB, $this->orgB);

        foreach ([$this->orgA, $this->orgB] as $org) {
            Owner::withoutGlobalScopes()->create([
                'organization_id' => $org->id, 'first_name' => 'Owner', 'last_name' => $org->name,
            ]);
        }

        Route::middleware(['web', 'auth', EnsureTenantContext::class, EnsureOrganizationAccess::class])
            ->get('/_test/whoami', fn () => response()->json([
                'organization' => app(TenantContext::class)->getTenantId(),
                'owners' => Owner::query()->pluck('last_name'),
            ]));
    }

    private function attach(User $user, Organization $org, bool $default = true): void
    {
        DB::table('user_organizations')->insert([
            'user_id' => $user->id, 'organization_id' => $org->id, 'is_default' => $default, 'joined_at' => now(),
        ]);
    }

    #[Test]
    public function tenantIsTheMembershipOrganization(): void
    {
        $response = $this->actingAs($this->userA)->getJson('/_test/whoami');

        $response->assertOk()->assertJsonPath('organization', (string) $this->orgA->id);
        $this->assertSame(['Org A'], $response->json('owners'));
    }

    #[Test]
    public function headerCannotSelectAnotherOrganization(): void
    {
        $response = $this->actingAs($this->userA)
            ->withHeader('X-Organization-ID', (string) $this->orgB->id)
            ->getJson('/_test/whoami');

        $response->assertNotFound();
        $this->assertStringNotContainsString('Org B', $response->getContent());
    }

    #[Test]
    public function foreignAndNonexistentOrganizationsAreIndistinguishable(): void
    {
        $foreign = $this->actingAs($this->userA)->withHeader('X-Organization-ID', (string) $this->orgB->id)->getJson('/_test/whoami');
        $missing = $this->actingAs($this->userA)->withHeader('X-Organization-ID', '987654')->getJson('/_test/whoami');

        $this->assertSame($foreign->getStatusCode(), $missing->getStatusCode());
        $this->assertSame($foreign->getContent(), $missing->getContent());
    }

    #[Test]
    public function requestInputCannotSelectAnotherOrganization(): void
    {
        $response = $this->actingAs($this->userA)->getJson('/_test/whoami?organization_id='.$this->orgB->id.'&tenant='.$this->orgB->id);

        $response->assertOk();
        $this->assertSame(['Org A'], $response->json('owners'));
    }

    #[Test]
    public function forgedSessionOrganizationIsIgnored(): void
    {
        $response = $this->actingAs($this->userA)
            ->withSession(['current_organization_id' => $this->orgB->id])
            ->getJson('/_test/whoami');

        $response->assertOk()->assertJsonPath('organization', (string) $this->orgA->id);
    }

    #[Test]
    public function userCanSwitchOnlyBetweenOwnMemberships(): void
    {
        $this->attach($this->userA, $this->orgB, false);
        $this->orgB->refresh();

        $this->actingAs($this->userA)
            ->postJson('/organizations/switch', ['organization_id' => $this->orgB->id])
            ->assertOk();

        $this->assertSame((string) $this->orgB->id, session('current_organization_id') ? (string) session('current_organization_id') : null);
    }

    #[Test]
    public function switchingToForeignOrganizationIsUniform404(): void
    {
        $foreign = $this->actingAs($this->userA)->postJson('/organizations/switch', ['organization_id' => $this->orgB->id]);
        $missing = $this->actingAs($this->userA)->postJson('/organizations/switch', ['organization_id' => 987654]);

        $foreign->assertNotFound();
        $this->assertSame($foreign->getContent(), $missing->getContent());
    }
}
