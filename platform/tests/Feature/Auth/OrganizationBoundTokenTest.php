<?php

namespace Tests\Feature\Auth;

use App\Models\Organization;
use App\Models\Owner;
use App\Models\User;
use App\Support\Auth\OrganizationTokens;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/**
 * A-15 (AUDIT S7): staff API tokens are bound to one organization and checked on every request.
 * No staff-token API exists yet, so a probe route carries the middleware these routes must carry.
 */
class OrganizationBoundTokenTest extends TestCase
{
    use PortFixtures;
    use UsesRlsRole;

    private Organization $orgA;

    private Organization $orgB;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['api', 'auth:api', 'token.org'])->get('/api/_probe/owners', function () {
            return response()->json(['organization' => app('tenant')->getTenantId(), 'owners' => DB::table('owners')->pluck('first_name')->all()]);
        });

        $this->orgA = $this->makeOrg('A');
        $this->orgB = $this->makeOrg('B');
        $this->makeOwner($this->orgA, 'a@example.test', 'Alfa');
        $this->makeOwner($this->orgB, 'b@example.test', 'Beta');
        $this->user = $this->makeUser('staff@example.test');
        DB::table('user_organizations')->insert(['user_id' => $this->user->id, 'organization_id' => $this->orgA->id, 'is_default' => true, 'joined_at' => now()]);

        $this->actAsAppRole();
        $this->setDbContext(null);
    }

    private function token(int $orgId, array $abilities = ['owners:read']): string
    {
        return $this->asOwner(fn () => app(OrganizationTokens::class)->issue($this->user, $orgId, $abilities))->plainTextToken;
    }

    /** @return array<string, string> */
    private function bearer(string $token): array
    {
        return ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'];
    }

    #[Test]
    public function aTokenOpensOnlyItsOwnOrganizationUnderRls(): void
    {
        $response = $this->getJson('/api/_probe/owners', $this->bearer($this->token($this->orgA->id)))->assertOk();

        $this->assertSame((string) $this->orgA->id, (string) $response->json('organization'));
        $this->assertSame(['Alfa'], $response->json('owners'));
    }

    #[Test]
    public function aTokenCannotBeIssuedForAnOrganizationTheUserDoesNotBelongTo(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->asOwner(fn () => app(OrganizationTokens::class)->issue($this->user, $this->orgB->id, ['owners:read']));
    }

    #[Test]
    public function wildcardAndReservedAbilitiesAreRefusedAtIssue(): void
    {
        foreach ([['*'], [], ['portal'], ['org:999'], ['owner:1']] as $abilities) {
            try {
                $this->asOwner(fn () => app(OrganizationTokens::class)->issue($this->user, $this->orgA->id, $abilities));
                $this->fail('issue must be refused for '.json_encode($abilities));
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    #[Test]
    public function aTokenWithoutOrAmbiguousOrganizationClaimIsRefused(): void
    {
        $plain = fn (array $abilities) => $this->asOwner(fn () => $this->user->createToken('x', $abilities))->plainTextToken;

        $this->getJson('/api/_probe/owners', $this->bearer($plain(['owners:read'])))->assertForbidden();
        $this->getJson('/api/_probe/owners', $this->bearer($plain(['*'])))->assertForbidden();
        $this->getJson('/api/_probe/owners', $this->bearer($plain(['org:'.$this->orgA->id, 'org:'.$this->orgB->id])))->assertForbidden();
        $this->getJson('/api/_probe/owners', $this->bearer($plain(['org:abc'])))->assertForbidden();
    }

    #[Test]
    public function aForgedClaimForAnotherOrganizationIsRefusedBecauseMembershipIsChecked(): void
    {
        $forged = $this->asOwner(fn () => $this->user->createToken('forged', ['org:'.$this->orgB->id]))->plainTextToken;

        $this->getJson('/api/_probe/owners', $this->bearer($forged))->assertForbidden();
    }

    #[Test]
    public function theHeaderCannotRedirectTheTokenToAnotherOrganization(): void
    {
        $response = $this->getJson('/api/_probe/owners', $this->bearer($this->token($this->orgA->id)) + ['X-Organization-ID' => (string) $this->orgB->id])->assertOk();

        $this->assertSame(['Alfa'], $response->json('owners'));
    }

    #[Test]
    public function endingTheMembershipKillsTheTokenOnTheNextRequest(): void
    {
        $headers = $this->bearer($this->token($this->orgA->id));
        $this->getJson('/api/_probe/owners', $headers)->assertOk();

        $this->asOwner(fn () => DB::table('user_organizations')->where('user_id', $this->user->id)->update(['left_at' => now()]));

        $this->getJson('/api/_probe/owners', $headers)->assertForbidden();
    }

    #[Test]
    public function anOwnerPortalTokenIsNotAStaffToken(): void
    {
        $token = $this->asOwner(function () {
            $owner = Owner::withoutGlobalScopes()->where('organization_id', $this->orgA->id)->first();

            return $owner->createToken('p', ['portal', 'org:'.$this->orgA->id, 'owner:'.$owner->id]);
        })->plainTextToken;

        $this->getJson('/api/_probe/owners', $this->bearer($token))->assertUnauthorized();
    }

    #[Test]
    public function everyTokenProtectedRouteIsGuardedByTheRightMiddlewarePair(): void
    {
        foreach (Route::getRoutes() as $route) {
            $middleware = $route->gatherMiddleware();
            $uri = $route->uri();
            if (str_starts_with($uri, 'api/_probe')) {
                continue;
            }

            $this->assertNotContains('auth:sanctum', $middleware, "{$uri}: 'auth:sanctum' accepts any tokenable; use auth:portal or auth:api");
            if (in_array('auth:api', $middleware, true)) {
                $this->assertContains('token.org', $middleware, "{$uri}: staff token routes must carry token.org");
            }
            if (in_array('auth:portal', $middleware, true)) {
                $this->assertContains('portal.owner', $middleware, "{$uri}: portal routes must carry portal.owner");
            }
        }
    }
}
