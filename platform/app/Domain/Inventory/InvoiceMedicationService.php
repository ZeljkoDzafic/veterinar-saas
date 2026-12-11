<?php

namespace App\Domain\Inventory;

use App\Models\Animal;
use App\Models\InventoryBatch;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Invoice;
use App\Services\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Medication stock on the invoice (D-05, stock part only). Adding a medication line to a DRAFT
 * invoice dispenses the stock FEFO through InventoryService (one idempotent movement per batch,
 * tied to the invoice); removing the line returns the stock with `return` movements. The invoice
 * totals move by exactly that line (existing lines are never recomputed).
 *
 * NEPOTVRĐENO: prescription / controlled-substance rules are not modelled (regulatory review
 * pending), so controlled items are refused here and must go through the manual process. The item
 * `sale_price` is treated as a NET price; VAT comes from the item `vat_rate`.
 */
class InvoiceMedicationService
{
    public function __construct(private readonly InventoryService $inventory) {}

    /** @return array<string, mixed> the line that was added */
    public function addLine(Invoice $invoice, InventoryItem $item, float $quantity, ?Animal $animal = null, ?float $unitPrice = null): array
    {
        $this->assertEditable($invoice);
        if ($item->is_controlled || $item->type === 'controlled_substance') {
            throw new \DomainException('controlled_item_not_supported');
        }
        $price = $unitPrice ?? ($item->sale_price !== null ? (float) $item->sale_price : null);
        if ($price === null || $price < 0) {
            throw new \DomainException('price_missing');
        }

        return DB::transaction(function () use ($invoice, $item, $quantity, $animal, $price) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $lineId = (string) Str::uuid();
            $movements = $this->inventory->dispenseStock(
                (string) $invoice->organization_id, (string) $item->id, $quantity, null,
                $animal !== null ? (string) $animal->id : ($invoice->animal_id !== null ? (string) $invoice->animal_id : null),
                null, 'invoice '.$invoice->invoice_number, 'inv'.$invoice->id.'-'.$lineId,
            );
            InventoryMovement::query()->whereIn('id', array_map(fn ($m) => $m->id, $movements))->update(['related_invoice_id' => $invoice->id]);

            $net = round($quantity * $price, 2);
            $vat = round($net * (float) $item->vat_rate / 100, 2);
            $line = [
                'id' => $lineId, 'type' => 'medication', 'inventory_item_id' => $item->id, 'description' => $item->name,
                'quantity' => $quantity, 'unit' => $item->default_unit, 'unit_price' => $price,
                'vat_rate' => (float) $item->vat_rate, 'net' => $net, 'vat' => $vat,
                'movement_ids' => array_map(fn ($m) => $m->id, $movements),
            ];
            $this->apply($invoice, [...($invoice->line_items ?? []), $line], $net, $vat);

            return $line;
        });
    }

    public function removeLine(Invoice $invoice, string $lineId): void
    {
        $this->assertEditable($invoice);

        DB::transaction(function () use ($invoice, $lineId) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $lines = collect($invoice->line_items ?? []);
            $line = $lines->first(fn ($l) => ($l['id'] ?? null) === $lineId && ($l['type'] ?? null) === 'medication');
            if ($line === null) {
                throw new \DomainException('line_not_found');
            }

            foreach (InventoryMovement::query()->whereIn('id', $line['movement_ids'])->where('type', 'dispense')->get() as $m) {
                $qty = abs((float) $m->quantity);
                $batch = InventoryBatch::query()->lockForUpdate()->find($m->batch_id);
                if ($batch !== null) {
                    $batch->increment('quantity_remaining', $qty);
                    if ($batch->status === 'depleted') {
                        $batch->update(['status' => 'active']);
                    }
                }
                InventoryMovement::create([
                    'organization_id' => $invoice->organization_id, 'inventory_item_id' => $m->inventory_item_id, 'batch_id' => $m->batch_id,
                    'type' => 'return', 'quantity' => $qty, 'unit' => $m->unit, 'unit_cost' => $m->unit_cost,
                    'related_invoice_id' => $invoice->id, 'performed_by' => auth()->id(), 'reason' => 'invoice line removed',
                    'idempotency_key' => 'inv'.$invoice->id.'-'.$lineId.':ret:'.$m->id, 'occurred_at' => now(),
                ]);
            }

            $this->apply($invoice, $lines->reject(fn ($l) => ($l['id'] ?? null) === $lineId)->values()->all(), -(float) $line['net'], -(float) $line['vat']);
        });
    }

    private function assertEditable(Invoice $invoice): void
    {
        if ($invoice->status !== 'draft') {
            throw new \DomainException('invoice_not_draft');
        }
    }

    /** @param list<array<string, mixed>> $lines */
    private function apply(Invoice $invoice, array $lines, float $netDelta, float $vatDelta): void
    {
        $invoice->forceFill([
            'line_items' => $lines,
            'subtotal' => round((float) $invoice->subtotal + $netDelta, 2),
            'vat_amount' => round((float) $invoice->vat_amount + $vatDelta, 2),
            'total' => round((float) $invoice->total + $netDelta + $vatDelta, 2),
        ])->save();
    }
}
