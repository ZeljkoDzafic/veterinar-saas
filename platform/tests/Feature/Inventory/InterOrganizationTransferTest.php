<?php

namespace Tests\Feature\Inventory;

use App\Domain\Groups\GroupRuleViolation;
use App\Domain\Groups\GroupUserLimit;
use App\Domain\Inventory\Exceptions\StockTransferException;
use App\Domain\Inventory\InterOrganizationTransferService;
use App\Models\InventoryBatch;
use App\Models\Organization;
use App\Models\StockTransfer;
use App\Models\User;
use App\Services\InventoryService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\TenderFixtures;
use Tests\TestCase;

/** TG-09 (otprema + potvrda prijema između organizacija grupacije) i TG-10 (ograničenje korisnika), kao ograničena DB uloga. */
class InterOrganizationTransferTest extends TestCase
{
    use TenderFixtures, UsesRlsRole;

    private Organization $hq;

    private Organization $clinic;

    private Organization $other;

    private User $hqUser;

    private User $clinicUser;

    private $hqWarehouse;

    private $clinicWarehouse;

    protected function setUp(): void
    {
        parent::setUp();
        $this->hq = $this->makeHeadquarters('Centrala');
        $this->clinic = $this->makeUnit($this->hq, Organization::TYPE_CLINIC, 'Ambulanta');
        $this->other = $this->makeOrg('Tuđa praksa');
        $this->hqUser = $this->memberOf($this->hq, 'central_warehouse');
        $this->clinicUser = $this->memberOf($this->clinic, 'org_admin');
        $this->hqWarehouse = $this->makeWarehouse($this->hq, 'CEN', 'central', true);
        $this->clinicWarehouse = $this->makeWarehouse($this->clinic, 'AMB', 'unit', true);
        $this->outsider = $this->makeUser('tudji@example.test');
        $this->actingAs($this->hqUser);
        app(TenantContext::class)->setTenant($this->hq);
        $item = $this->makeItem($this->hq, 'ABX');
        app(InventoryService::class)->receiveStock((string) $this->hq->id, (string) $item->id, 10, 'LOT-1', now()->addYear()->toDateString(), 2.5, warehouseId: (string) $this->hqWarehouse->id);
        $this->itemId = $item->id;
        $this->actAsAppRole();
    }

    private int $itemId;

    private User $outsider;

    private function as(Organization $org, User $user, callable $fn): mixed
    {
        $this->actingAs($user);

        return app(TenantContext::class)->runAs($org, $fn);
    }

    private function ship(float $qty = 4)
    {
        return $this->as($this->hq, $this->hqUser, fn () => app(InterOrganizationTransferService::class)
            ->ship($this->hqUser, $this->clinic->id, $this->hqWarehouse->id, [['item_id' => $this->itemId, 'quantity' => $qty]], 'dopuna'));
    }

    private function stock(Organization $org): float
    {
        return (float) $this->as($org, $org->is($this->hq) ? $this->hqUser : $this->clinicUser, fn () => InventoryBatch::query()->sum('quantity_remaining'));
    }

    #[Test]
    public function shipmentReducesSenderStockAndReceiptAddsToReceiverWithSameBatchAndExpiry(): void
    {
        $transfer = $this->ship(4);
        $this->assertSame(6.0, $this->stock($this->hq));
        $this->assertSame(0.0, $this->stock($this->clinic), 'receiver gets stock only on confirmation');

        $this->as($this->clinic, $this->clinicUser, fn () => app(InterOrganizationTransferService::class)
            ->receive($this->clinicUser, $transfer->id, $this->clinicWarehouse->id));

        $this->assertSame(4.0, $this->stock($this->clinic));
        $batch = $this->as($this->clinic, $this->clinicUser, fn () => InventoryBatch::query()->firstOrFail());
        $this->assertSame('LOT-1', $batch->batch_number);
        $this->assertSame(now()->addYear()->toDateString(), $batch->expiry_date->toDateString());
        $this->assertSame(StockTransfer::RECEIVED, $this->as($this->hq, $this->hqUser, fn () => StockTransfer::query()->firstOrFail())->status);
    }

    #[Test]
    public function partialReceiptIsRecordedAsDiscrepancy(): void
    {
        $transfer = $this->ship(4);
        $done = $this->as($this->clinic, $this->clinicUser, fn () => app(InterOrganizationTransferService::class)
            ->receive($this->clinicUser, $transfer->id, $this->clinicWarehouse->id, [3]));

        $this->assertSame(3.0, $this->stock($this->clinic));
        $this->assertSame(3.0, (float) $done->receipt[0]['received']);
        $this->assertSame(4.0, (float) $done->receipt[0]['shipped']);
    }

    #[Test]
    public function rejectedShipmentCanBeTakenBackAndSecondProcessingIsRefused(): void
    {
        $transfer = $this->ship(4);
        $this->as($this->clinic, $this->clinicUser, fn () => app(InterOrganizationTransferService::class)->reject($this->clinicUser, $transfer->id, 'oštećena ambalaža'));
        $this->assertSame(6.0, $this->stock($this->hq), 'rejected stock stays in transit');

        try {
            $this->as($this->clinic, $this->clinicUser, fn () => app(InterOrganizationTransferService::class)->receive($this->clinicUser, $transfer->id, $this->clinicWarehouse->id));
            $this->fail('A rejected shipment must not be receivable.');
        } catch (StockTransferException) {
            $this->addToAssertionCount(1);
        }

        $this->as($this->hq, $this->hqUser, fn () => app(InterOrganizationTransferService::class)->takeBack($this->hqUser, $transfer->id));
        $this->assertSame(10.0, $this->stock($this->hq));
    }

    #[Test]
    public function senderCanCancelBeforeReceiverResponds(): void
    {
        $transfer = $this->ship(4);
        $this->as($this->hq, $this->hqUser, fn () => app(InterOrganizationTransferService::class)->cancel($this->hqUser, $transfer->id));
        $this->assertSame(10.0, $this->stock($this->hq));
    }

    #[Test]
    public function shippingOutsideTheGroupIsRefused(): void
    {
        $this->expectException(StockTransferException::class);
        $this->as($this->hq, $this->hqUser, fn () => app(InterOrganizationTransferService::class)
            ->ship($this->hqUser, $this->other->id, $this->hqWarehouse->id, [['item_id' => $this->itemId, 'quantity' => 1]]));
    }

    #[Test]
    public function repeatedShipRequestWithSameKeyIsIdempotent(): void
    {
        $call = fn () => $this->as($this->hq, $this->hqUser, fn () => app(InterOrganizationTransferService::class)
            ->ship($this->hqUser, $this->clinic->id, $this->hqWarehouse->id, [['item_id' => $this->itemId, 'quantity' => 2]], null, 'key-1'));
        $first = $call();
        $second = $call();

        $this->assertSame($first->id, $second->id);
        $this->assertSame(8.0, $this->stock($this->hq));
    }

    #[Test]
    public function thirdOrganizationSeesNoShipmentAndCannotChangeOne(): void
    {
        $transfer = $this->ship(4);

        $visible = $this->as($this->other, $this->outsider, fn () => StockTransfer::query()->count());
        $this->assertSame(0, $visible);

        $affected = $this->as($this->other, $this->outsider, fn () => DB::table('stock_transfers')->where('id', $transfer->id)->update(['status' => 'cancelled']));
        $this->assertSame(0, $affected);
    }

    #[Test]
    public function receiverCannotRewriteShipmentContentAndNobodyCanDeleteIt(): void
    {
        $transfer = $this->ship(4);

        $this->as($this->clinic, $this->clinicUser, function () use ($transfer) {
            try {
                DB::transaction(fn () => DB::table('stock_transfers')->where('id', $transfer->id)->update(['lines' => '[]']));
                $this->fail('content must be immutable');
            } catch (QueryException $e) {
                $this->assertStringContainsString('immutable', $e->getMessage());
            }
        });

        $deleted = $this->as($this->hq, $this->hqUser, fn () => DB::table('stock_transfers')->where('id', $transfer->id)->delete());
        $this->assertSame(0, $deleted);
    }

    #[Test]
    public function groupUserLimitBlocksTheHundredAndFirstUserButNotAnExistingMember(): void
    {
        $this->actAsOwnerRole();
        config(['groups.max_users' => 3]); // hqUser + clinicUser already, one slot left
        $limit = app(GroupUserLimit::class);

        $limit->attach($this->clinic, $this->makeUser('treci@example.test')->id);
        $this->assertSame(3, $limit->usedBy($this->hq));

        try {
            $limit->attach($this->clinic, $this->makeUser('cetvrti@example.test')->id);
            $this->fail('limit must hold');
        } catch (GroupRuleViolation) {
            $this->addToAssertionCount(1);
        }

        $limit->attach($this->hq, $this->clinicUser->id); // already in the group: no new seat
        $this->assertSame(3, $limit->usedBy($this->clinic));
        $this->assertSame(0, $limit->usedBy($this->other));
    }
}
