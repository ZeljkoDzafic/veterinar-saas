<?php

namespace Tests\Feature\Portal;

use App\Models\Farm;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\SystemContext;
use Database\Seeders\PortalDemoSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\TestCase;

/** Demo podaci za javni demo: vlasnik ljubimca i vlasnik gazdinstva se prijavljuju u web portal. */
class PortalDemoSeederTest extends TestCase
{
    use UsesRlsRole;

    private const PASSWORD = 'demo-lozinka-12345';

    protected function setUp(): void
    {
        parent::setUp();
        putenv('DEMO_PASSWORD='.self::PASSWORD);
    }

    protected function tearDown(): void
    {
        putenv('DEMO_PASSWORD');
        putenv('DEMO_SEED_ALLOW');
        parent::tearDown();
    }

    private function seed_demo(): void
    {
        $this->actAsOwnerRole();
        $this->seed(PortalDemoSeeder::class);
        $this->seed(PortalDemoSeeder::class); // idempotentno
        $this->actAsAppRole();
    }

    #[Test]
    public function seederIsIdempotentAndCreatesFarm(): void
    {
        $this->seed_demo();

        SystemContext::run(function () {
            $this->assertSame(1, Organization::withoutGlobalScopes()->count());
            $this->assertSame(1, Farm::withoutGlobalScopes()->count());
        });
    }

    #[Test]
    public function petOwnerAndFarmerCanSignInToTheWebPortal(): void
    {
        $this->seed_demo();

        $this->post('/moj-portal/prijava/email', ['email' => 'marko.m@example.com', 'password' => self::PASSWORD])
            ->assertRedirect();
        $this->get('/moj-portal/ljubimci')->assertOk()->assertSee('Rex');
        $this->post('/moj-portal/odjava');

        $this->flushSession();
        $this->post('/moj-portal/prijava/email', ['email' => 'hasan.d@example.com', 'password' => self::PASSWORD])
            ->assertRedirect();
        $this->get('/moj-portal/gazdinstva')->assertOk()->assertSee('Gazdinstvo Delić');
    }

    #[Test]
    public function wrongPasswordDoesNotSignIn(): void
    {
        $this->seed_demo();

        $this->post('/moj-portal/prijava/email', ['email' => 'marko.m@example.com', 'password' => 'pogresna-lozinka-1'])
            ->assertSessionHasErrors('email');
    }

    #[Test]
    public function legacyDevAccountsAreLockedAndRealOrganizationsAreRefused(): void
    {
        $this->actAsOwnerRole();
        $this->seed(RoleSeeder::class);
        $this->seed(UserSeeder::class);
        $this->assertTrue(Hash::check('password123', User::where('email', 'owner@demo.ba')->value('password')));

        $this->seed(PortalDemoSeeder::class);
        $this->assertFalse(Hash::check('password123', User::where('email', 'owner@demo.ba')->value('password')));
        $this->assertFalse(Hash::check('password123', User::where('email', 'admin@veterinar-saas.example')->value('password')));

        SystemContext::run(fn () => Organization::withoutGlobalScopes()->create(['name' => 'Prava ambulanta', 'slug' => 'prava-ambulanta', 'country_code' => 'BA', 'status' => 'active']));
        $this->expectExceptionMessage('nisu demo');
        $this->seed(PortalDemoSeeder::class);
    }

    #[Test]
    public function productionRefusesWithoutExplicitAllowance(): void
    {
        $this->app['env'] = 'production';
        $this->actAsOwnerRole();

        $this->expectExceptionMessage('DEMO_SEED_ALLOW');
        (new PortalDemoSeeder)->run();
    }
}
