<?php

namespace App\Domain\Inventory;

use App\Domain\Events\OutboxEventRecorder;
use App\Domain\Groups\OrganizationGroupService;
use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Inventory\Exceptions\StockTransferException;
use App\Models\InventoryBatch;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Organization;
use App\Models\StockTransfer;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * TG-09: prenos zalihe između ORGANIZACIJA iste grupacije kao otprema + potvrda prijema.
 *
 *  - otprema (pošiljalac): zaliha izlazi iz njegovog skladišta odmah (kretanje -x po seriji), a snimak
 *    stavki (artikal, serija, rok, količina) ostaje u `stock_transfers.lines`;
 *  - potvrda prijema (primalac): zaliha ulazi u NJEGOVO skladište tek kad je potvrdi, sa istom serijom
 *    i rokom; razlika između poslatog i primljenog se bilježi kao neslaganje;
 *  - odbijanje (primalac) ostavlja zalihu "u tranzitu" dok je pošiljalac ne vrati (`takeBack`);
 *  - otkazivanje (pošiljalac) je moguće samo dok primalac nije odgovorio.
 *
 * Svaka strana piše isključivo u svom tenant kontekstu (RLS); prelazi stanja i zaštita sadržaja otpreme
 * su u okidaču `stock_transfers_guard`. Kontrolisane supstance se ne prenose ovim tokom (regulatorno,
 * zahtijevaju poseban dokument), a prenos je moguć samo unutar iste grupacije.
 */
class InterOrganizationTransferService
{
    public function __construct(
        private readonly TenantContext $tenants,
        private readonly OrganizationGroupService $groups,
        private readonly OutboxEventRecorder $outbox,
        private readonly AuditLogger $audit,
        private readonly WarehouseStockService $warehouses,
    ) {}

    /**
     * @param  list<array{item_id: int|string, quantity: float|int|string, batch_id?: int|string|null}>  $items
     *
     * @throws StockTransferException
     * @throws InsufficientStockException
     */
    public function ship(User $actor, int|string $receiverId, int|string $sourceWarehouseId, array $items, ?string $note = null, ?string $idempotencyKey = null): StockTransfer
    {
        $sender = $this->currentOrganization();
        Gate::forUser($actor)->authorize('warehouse.transfer', $sender);

        $peerIds = array_column($this->groups->peers($sender), 'id');
        if (! in_array((int) $receiverId, $peerIds, true)) {
            throw StockTransferException::of('not_in_group');
        }
        if ($items === []) {
            throw StockTransferException::of('no_lines');
        }

        return DB::transaction(function () use ($actor, $sender, $receiverId, $sourceWarehouseId, $items, $note, $idempotencyKey) {
            if ($idempotencyKey !== null && $idempotencyKey !== '') {
                $existing = StockTransfer::query()->where('organization_id', $sender->id)
                    ->where('reference', $this->referenceFor($sender, $idempotencyKey))->first();
                if ($existing !== null) {
                    return $existing;
                }
            }

            $source = Warehouse::query()->where('organization_id', $sender->id)->where('id', $sourceWarehouseId)->first();
            if ($source === null || ! $source->is_active) {
                throw StockTransferException::of('warehouse_unavailable');
            }

            $reference = $idempotencyKey !== null && $idempotencyKey !== '' ? $this->referenceFor($sender, $idempotencyKey) : (string) Str::uuid();
            $receiver = $this->peerName((int) $receiverId);
            $lines = [];

            foreach ($items as $entry) {
                $quantity = (float) $entry['quantity'];
                if ($quantity <= 0) {
                    throw StockTransferException::of('quantity_positive');
                }
                $item = InventoryItem::query()->where('organization_id', $sender->id)->where('id', $entry['item_id'])->first();
                if ($item === null) {
                    throw StockTransferException::of('item_unavailable');
                }
                if ($item->is_controlled || $item->type === 'controlled_substance') {
                    throw StockTransferException::of('controlled', ['item' => $item->name]);
                }

                $batches = $this->warehouses->transferableBatches($sender->id, $item->id, $source)
                    ->when(! empty($entry['batch_id']), fn ($q) => $q->where('id', $entry['batch_id']))
                    ->lockForUpdate()->get();
                $available = (float) $batches->sum('quantity_remaining');
                if ($batches->isEmpty() || $available < $quantity) {
                    throw new InsufficientStockException((string) __('inventory.errors.insufficient_at_source', ['missing' => max(0, $quantity - $available), 'unit' => $item->default_unit]));
                }

                $remaining = $quantity;
                foreach ($batches as $batch) {
                    if ($remaining <= 0) {
                        break;
                    }
                    $take = min($remaining, (float) $batch->quantity_remaining);
                    $this->changeBatch($batch, -$take);
                    if ($batch->warehouse_id === null) {
                        $batch->warehouse_id = $source->id;
                        $batch->save();
                    }
                    $this->movement($sender->id, $item, $batch, -$take, $actor, $reference, $source->id, null, (string) __('inventory.interorg.reason_ship', ['to' => $receiver]));
                    $lines[] = [
                        'source_item_id' => $item->id,
                        'source_batch_id' => $batch->id,
                        'item_code' => $item->code,
                        'item_name' => $item->name,
                        'item_type' => $item->type,
                        'unit' => $item->default_unit,
                        'form' => $item->form,
                        'pack_size' => $item->pack_size,
                        'atc_vet_code' => $item->atc_vet_code,
                        'requires_cold_chain' => (bool) $item->requires_cold_chain,
                        'batch_number' => $batch->batch_number,
                        'manufacture_date' => $batch->manufacture_date?->toDateString(),
                        'expiry_date' => $batch->expiry_date?->toDateString(),
                        'unit_cost' => $batch->unit_cost,
                        'quantity' => round($take, 3),
                    ];
                    $remaining -= $take;
                }
            }

            $transfer = StockTransfer::query()->create([
                'organization_id' => $sender->id,
                'receiver_organization_id' => (int) $receiverId,
                'reference' => $reference,
                'source_warehouse_id' => $source->id,
                'status' => StockTransfer::SHIPPED,
                'lines' => $lines,
                'note' => $note,
                'shipped_by' => $actor->getKey(),
                'shipped_at' => now(),
            ]);

            $this->audit->record('stock_transfer.shipped', null, ['receiver_organization_id' => (int) $receiverId, 'lines' => count($lines)], $sender->id, $actor->getKey(), $transfer->id, 'stock_transfers');
            $this->outbox->record((string) $sender->id, 'stock.shipped', StockTransfer::class, $transfer->id, ['reference' => $reference, 'receiver_organization_id' => (int) $receiverId, 'lines' => count($lines)]);

            return $transfer;
        });
    }

    /**
     * Potvrda prijema u tekućoj (primalac) organizaciji.
     *
     * @param  array<int, float|int|string>|null  $received  količina po indeksu stavke; null znači sve kako je poslato
     *
     * @throws StockTransferException
     */
    public function receive(User $actor, int|string $transferId, int|string $destinationWarehouseId, ?array $received = null, ?string $note = null): StockTransfer
    {
        $receiver = $this->currentOrganization();
        Gate::forUser($actor)->authorize('warehouse.transfer', $receiver);

        return DB::transaction(function () use ($actor, $receiver, $transferId, $destinationWarehouseId, $received, $note) {
            $transfer = $this->lockIncoming($receiver, $transferId);
            $destination = Warehouse::query()->where('organization_id', $receiver->id)->where('id', $destinationWarehouseId)->first();
            if ($destination === null || ! $destination->is_active) {
                throw StockTransferException::of('warehouse_unavailable');
            }

            $receipt = [];
            $anyReceived = false;
            foreach ($transfer->lines as $index => $line) {
                $shipped = (float) $line['quantity'];
                $got = $received === null ? $shipped : (float) ($received[$index] ?? 0);
                if ($got < 0 || $got > $shipped) {
                    throw StockTransferException::of('received_out_of_range', ['line' => $index + 1]);
                }
                $receipt[] = ['index' => $index, 'shipped' => $shipped, 'received' => $got];
                if ($got <= 0) {
                    continue;
                }
                $anyReceived = true;
                $item = $this->itemFor($receiver->id, $line);
                $batch = $this->batchFor($receiver->id, $item, $line, $destination);
                $this->changeBatch($batch, $got, true);
                $this->movement($receiver->id, $item, $batch, $got, $actor, $transfer->reference, null, $destination->id, (string) __('inventory.interorg.reason_receive', ['from' => $this->peerName((int) $transfer->organization_id)]));
            }

            if (! $anyReceived) {
                throw StockTransferException::of('nothing_received');
            }

            $this->transition($transfer, [
                'status' => StockTransfer::RECEIVED,
                'destination_warehouse_id' => $destination->id,
                'received_by' => $actor->getKey(),
                'received_at' => now(),
                'receipt' => $receipt,
                'receipt_note' => $note,
            ]);

            $discrepancy = collect($receipt)->contains(fn ($r) => abs($r['shipped'] - $r['received']) > 0.0005);
            $this->audit->record('stock_transfer.received', null, ['sender_organization_id' => (int) $transfer->organization_id, 'discrepancy' => $discrepancy], $receiver->id, $actor->getKey(), $transfer->id, 'stock_transfers');
            $this->outbox->record((string) $receiver->id, 'stock.received', StockTransfer::class, $transfer->id, ['reference' => $transfer->reference, 'discrepancy' => $discrepancy]);

            return $transfer;
        });
    }

    /** Primalac odbija cijelu otpremu (razlog je obavezan); zaliha ostaje "u tranzitu" do povrata pošiljaocu. */
    public function reject(User $actor, int|string $transferId, string $reason): StockTransfer
    {
        $receiver = $this->currentOrganization();
        Gate::forUser($actor)->authorize('warehouse.transfer', $receiver);
        if (trim($reason) === '') {
            throw StockTransferException::of('reason_required');
        }

        return DB::transaction(function () use ($actor, $receiver, $transferId, $reason) {
            $transfer = $this->lockIncoming($receiver, $transferId);
            $this->transition($transfer, [
                'status' => StockTransfer::REJECTED,
                'received_by' => $actor->getKey(),
                'received_at' => now(),
                'receipt' => array_map(fn ($l, $i) => ['index' => $i, 'shipped' => (float) $l['quantity'], 'received' => 0.0], $transfer->lines, array_keys($transfer->lines)),
                'receipt_note' => $reason,
            ]);
            $this->audit->record('stock_transfer.rejected', null, ['sender_organization_id' => (int) $transfer->organization_id], $receiver->id, $actor->getKey(), $transfer->id, 'stock_transfers');
            $this->outbox->record((string) $receiver->id, 'stock.rejected', StockTransfer::class, $transfer->id, ['reference' => $transfer->reference]);

            return $transfer;
        });
    }

    /** Pošiljalac otkazuje otpremu koju primalac još nije potvrdio ni odbio; zaliha se vraća. */
    public function cancel(User $actor, int|string $transferId): StockTransfer
    {
        return $this->closeBySender($actor, $transferId, StockTransfer::SHIPPED, StockTransfer::CANCELLED, 'stock_transfer.cancelled');
    }

    /** Pošiljalac preuzima nazad odbijenu otpremu; zaliha se vraća u izvorno skladište. */
    public function takeBack(User $actor, int|string $transferId): StockTransfer
    {
        return $this->closeBySender($actor, $transferId, StockTransfer::REJECTED, StockTransfer::RETURNED, 'stock_transfer.returned');
    }

    private function closeBySender(User $actor, int|string $transferId, string $from, string $to, string $event): StockTransfer
    {
        $sender = $this->currentOrganization();
        Gate::forUser($actor)->authorize('warehouse.transfer', $sender);

        return DB::transaction(function () use ($actor, $sender, $transferId, $from, $to, $event) {
            $transfer = StockTransfer::query()->where('organization_id', $sender->id)->whereKey($transferId)->lockForUpdate()->first();
            if ($transfer === null) {
                throw StockTransferException::of('not_found');
            }
            if ($transfer->status !== $from) {
                throw StockTransferException::of('wrong_state');
            }

            $source = Warehouse::query()->where('organization_id', $sender->id)->where('id', $transfer->source_warehouse_id)->first();
            foreach ($transfer->lines as $line) {
                $item = InventoryItem::query()->where('organization_id', $sender->id)->where('id', $line['source_item_id'])->first() ?? $this->itemFor($sender->id, $line);
                $batch = InventoryBatch::query()->where('organization_id', $sender->id)->where('id', $line['source_batch_id'])->lockForUpdate()->first()
                    ?? $this->batchFor($sender->id, $item, $line, $source);
                $this->changeBatch($batch, (float) $line['quantity']);
                $this->movement($sender->id, $item, $batch, (float) $line['quantity'], $actor, $transfer->reference, null, $source?->id, (string) __('inventory.interorg.reason_return'));
            }

            $this->transition($transfer, ['status' => $to, 'closed_by' => $actor->getKey(), 'closed_at' => now()]);
            $this->audit->record($event, null, ['receiver_organization_id' => (int) $transfer->receiver_organization_id], $sender->id, $actor->getKey(), $transfer->id, 'stock_transfers');

            return $transfer;
        });
    }

    private function lockIncoming(Organization $receiver, int|string $transferId): StockTransfer
    {
        $transfer = StockTransfer::query()->where('receiver_organization_id', $receiver->id)->whereKey($transferId)->lockForUpdate()->first();
        if ($transfer === null) {
            throw StockTransferException::of('not_found');
        }
        if ($transfer->status !== StockTransfer::SHIPPED) {
            throw StockTransferException::of('wrong_state');
        }

        return $transfer;
    }

    /** @param  array<string, mixed>  $attributes */
    private function transition(StockTransfer $transfer, array $attributes): void
    {
        if (array_key_exists('receipt', $attributes)) {
            $attributes['receipt'] = json_encode($attributes['receipt'], JSON_THROW_ON_ERROR);
        }
        $affected = StockTransfer::query()->whereKey($transfer->id)->where('status', $transfer->status)->update($attributes + ['updated_at' => now()]);
        if ($affected !== 1) {
            throw StockTransferException::of('wrong_state');
        }
        $transfer->refresh();
    }

    private function currentOrganization(): Organization
    {
        $organization = $this->tenants->getTenant();
        if (! $organization instanceof Organization) {
            throw StockTransferException::of('no_context');
        }

        return $organization;
    }

    private function referenceFor(Organization $sender, string $idempotencyKey): string
    {
        // determinističan UUID iz (organizacija, ključ): ponovljen zahtjev vraća istu otpremu
        $hash = md5($sender->id.'|'.$idempotencyKey);

        return sprintf('%s-%s-5%s-a%s-%s', substr($hash, 0, 8), substr($hash, 8, 4), substr($hash, 13, 3), substr($hash, 17, 3), substr($hash, 20, 12));
    }

    private function peerName(int $organizationId): string
    {
        return (string) (collect($this->groups->peers($this->currentOrganization()))->firstWhere('id', $organizationId)['name'] ?? '#'.$organizationId);
    }

    /** Artikal primaoca: po šifri (ako postoji), inače po nazivu i jedinici; nepostojeći se kreira iz snimka. */
    private function itemFor(int|string $organizationId, array $line): InventoryItem
    {
        $query = InventoryItem::query()->where('organization_id', $organizationId);
        $found = filled($line['item_code'] ?? null)
            ? (clone $query)->where('code', $line['item_code'])->first()
            : (clone $query)->where('name', $line['item_name'])->where('default_unit', $line['unit'])->first();

        if ($found !== null) {
            if ($found->default_unit !== $line['unit']) {
                throw StockTransferException::of('unit_mismatch', ['item' => $found->name, 'unit' => $line['unit']]);
            }

            return $found;
        }

        return InventoryItem::query()->create([
            'organization_id' => $organizationId,
            'code' => $line['item_code'] ?? null,
            'name' => $line['item_name'],
            'type' => $line['item_type'] ?? 'other',
            'form' => $line['form'] ?? null,
            'pack_size' => $line['pack_size'] ?? null,
            'atc_vet_code' => $line['atc_vet_code'] ?? null,
            'requires_cold_chain' => (bool) ($line['requires_cold_chain'] ?? false),
            'requires_batch_tracking' => true,
            'requires_expiry_tracking' => filled($line['expiry_date'] ?? null),
            'default_unit' => $line['unit'],
            'is_active' => true,
        ]);
    }

    /** Serija u odredišnom skladištu (isti broj serije): postojeća se dopunjuje, inače se kreira iz snimka. */
    private function batchFor(int|string $organizationId, InventoryItem $item, array $line, ?Warehouse $warehouse): InventoryBatch
    {
        $existing = InventoryBatch::query()
            ->where('organization_id', $organizationId)
            ->where('inventory_item_id', $item->id)
            ->where('batch_number', $line['batch_number'])
            ->where(fn ($q) => $q->where('warehouse_id', $warehouse?->id)->when($warehouse?->is_default, fn ($w) => $w->orWhereNull('warehouse_id')))
            ->lockForUpdate()->first();

        if ($existing !== null) {
            $existing->warehouse_id = $warehouse?->id;

            return $existing;
        }

        $expired = filled($line['expiry_date'] ?? null) && $line['expiry_date'] < now()->toDateString();

        return InventoryBatch::query()->create([
            'organization_id' => $organizationId,
            'inventory_item_id' => $item->id,
            'warehouse_id' => $warehouse?->id,
            'batch_number' => $line['batch_number'],
            'manufacture_date' => $line['manufacture_date'] ?? null,
            'expiry_date' => $line['expiry_date'] ?? null,
            'quantity_received' => 0,
            'quantity_remaining' => 0,
            'unit_cost' => $line['unit_cost'] ?? null,
            'status' => $expired ? 'expired' : 'active',
        ]);
    }

    private function changeBatch(InventoryBatch $batch, float $delta, bool $received = false): void
    {
        $batch->quantity_remaining = (float) $batch->quantity_remaining + $delta;
        if ($received) {
            $batch->quantity_received = (float) $batch->quantity_received + $delta;
        }
        if ($batch->quantity_remaining <= 0) {
            $batch->status = 'depleted';
        } elseif ($batch->status === 'depleted') {
            $batch->status = 'active';
        }
        if ((float) $batch->quantity_received < (float) $batch->quantity_remaining) {
            $batch->quantity_received = $batch->quantity_remaining; // serija vraćena/kreirana iz snimka
        }
        $batch->save();
    }

    private function movement(int|string $organizationId, InventoryItem $item, InventoryBatch $batch, float $signed, User $actor, string $reference, int|string|null $sourceWarehouse, int|string|null $destinationWarehouse, string $reason): void
    {
        InventoryMovement::query()->create([
            'organization_id' => $organizationId,
            'inventory_item_id' => $item->id,
            'batch_id' => $batch->id,
            'type' => 'transfer',
            'quantity' => $signed,
            'unit' => $item->default_unit,
            'unit_cost' => $batch->unit_cost,
            'source_warehouse_id' => $sourceWarehouse,
            'destination_warehouse_id' => $destinationWarehouse,
            'performed_by' => $actor->getKey(),
            'reason' => $reason,
            'transfer_ref' => $reference,
            'occurred_at' => now(),
        ]);
    }
}
