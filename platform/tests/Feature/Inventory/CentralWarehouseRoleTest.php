<?php

namespace Tests\Feature\Inventory;

use App\Filament\Practice\Pages\StockTransfer;
use App\Filament\Practice\Resources\Warehouses\WarehouseResource;
use App\Http\Middleware\RestrictWarehouseOnlyRole;
use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\TenderFixtures;
use Tests\TestCase;

class CentralWarehouseRoleTest extends TestCase
{
    use TenderFixtures;

    private Organization $org;

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = $this->makeOrg('Centrala');
    }

    #[Test]
    public function theCentralWarehouseRoleCanManageWarehousesAndTransfers(): void
    {
        $this->actAsMember($this->memberOf($this->org, 'central_warehouse'), $this->org);

        $this->assertTrue(WarehouseResource::canViewAny());
        $this->assertTrue(WarehouseResource::canCreate());
        $this->assertTrue(StockTransfer::canAccess());
    }

    #[Test]
    public function receptionAndVetsDoNotManageWarehouses(): void
    {
        $this->actAsMember($this->memberOf($this->org, 'reception'), $this->org);
        $this->assertFalse(WarehouseResource::canViewAny());
        $this->assertFalse(StockTransfer::canAccess());

        $this->actAsMember($this->memberOf($this->org, 'vet'), $this->org);
        $this->assertTrue(WarehouseResource::canViewAny(), 'a vet may view stock');
        $this->assertFalse(WarehouseResource::canCreate());
    }

    #[Test]
    public function theMiddlewareLimitsTheRoleToStockPages(): void
    {
        $user = $this->memberOf($this->org, 'central_warehouse');
        $this->actAsMember($user, $this->org);
        $middleware = app(RestrictWarehouseOnlyRole::class);
        $next = fn () => response('ok');

        $call = function (string $path) use ($middleware, $next, $user) {
            $request = Request::create('/'.$path);
            $request->setUserResolver(fn () => $user);

            try {
                return $middleware->handle($request, $next)->getStatusCode();
            } catch (HttpException $e) {
                return $e->getStatusCode();
            }
        };

        $this->assertSame(200, $call('practice'));
        $this->assertSame(200, $call('practice/warehouses'));
        $this->assertSame(200, $call('practice/inventory-items/1/edit'));
        $this->assertSame(200, $call('practice/stock-transfer'));
        $this->assertSame(403, $call('practice/animals'));
        $this->assertSame(403, $call('practice/encounters/5'));
        $this->assertSame(403, $call('practice/owners'));
        $this->assertSame(403, $call('practice/invoices'));
        $this->assertSame(403, $call('practice/calendar'));
    }

    #[Test]
    public function anotherRoleAlongsideLiftsTheRestriction(): void
    {
        $user = $this->memberOf($this->org, 'central_warehouse');
        DB::table('user_roles')->insert([
            'user_id' => $user->id, 'organization_id' => $this->org->id,
            'role_id' => DB::table('roles')->insertGetId(['key' => 'vet', 'name' => 'vet', 'created_at' => now(), 'updated_at' => now()]),
        ]);
        $this->actAsMember($user, $this->org);

        $request = Request::create('/practice/animals');
        $request->setUserResolver(fn () => $user);
        $response = app(RestrictWarehouseOnlyRole::class)->handle($request, fn () => response('ok'));

        $this->assertSame(200, $response->getStatusCode());
    }
}
