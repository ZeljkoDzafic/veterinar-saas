<?php

namespace App\Domain\Inventory;

use App\Models\InventoryMovement;
use App\Models\Organization;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Izvještaj kretanja zalihe (TD Aneks 3, 2.6): historija kretanja po skladištu, artiklu i periodu,
 * sa serijom i rokom trajanja, te utrošak po veterinaru/korisniku. Radi nad tekućom organizacijom
 * (TenantScope + RLS); nema podataka o vlasnicima ni životinjama (samo id povezanog pregleda).
 */
class StockMovementReport
{
    public const MAX_ROWS = 2000;

    /**
     * @param  array{from?: ?CarbonInterface, to?: ?CarbonInterface, warehouse_id?: int|string|null, item_id?: int|string|null, type?: ?string}  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function rows(array $filters = []): Collection
    {
        return InventoryMovement::query()
            ->with(['inventoryItem', 'batch', 'sourceWarehouse', 'destinationWarehouse', 'performer'])
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('occurred_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->where('occurred_at', '<=', $to))
            ->when($filters['item_id'] ?? null, fn ($q, $id) => $q->where('inventory_item_id', $id))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['warehouse_id'] ?? null, fn ($q, $id) => $q->where(fn ($w) => $w->where('source_warehouse_id', $id)->orWhere('destination_warehouse_id', $id)))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(self::MAX_ROWS)
            ->get()
            ->map(fn (InventoryMovement $m) => [
                'occurred_at' => $m->occurred_at?->format('d.m.Y H:i'),
                'type' => (string) $m->type,
                'item' => (string) $m->inventoryItem?->name,
                'batch_number' => $m->batch?->batch_number,
                'expiry_date' => $m->batch?->expiry_date?->format('d.m.Y'),
                'quantity' => (float) $m->quantity,
                'unit' => (string) $m->unit,
                'source' => $m->sourceWarehouse?->name,
                'destination' => $m->destinationWarehouse?->name,
                'performed_by' => $m->performer !== null ? trim($m->performer->first_name.' '.$m->performer->last_name) : null,
                'reason' => $m->reason,
                'transfer_ref' => $m->transfer_ref,
            ]);
    }

    /**
     * Utrošak (dispense/administration/waste) po korisniku i artiklu; jedinice se ne miješaju.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return list<array{performed_by: string, item: string, unit: string, quantity: float}>
     */
    public function consumptionByUser(Collection $rows): array
    {
        return $rows->whereIn('type', ['dispense', 'administration', 'waste'])
            ->groupBy(fn (array $r) => ($r['performed_by'] ?? '—').'|'.$r['item'].'|'.$r['unit'])
            ->map(fn (Collection $g) => [
                'performed_by' => (string) ($g->first()['performed_by'] ?? '—'),
                'item' => (string) $g->first()['item'],
                'unit' => (string) $g->first()['unit'],
                'quantity' => abs((float) $g->sum('quantity')),
            ])
            ->values()
            ->all();
    }

    /** @param  array<string, mixed>  $filters */
    public function render(Organization $organization, array $filters = []): string
    {
        $rows = $this->rows($filters);

        return Pdf::setOptions(['isRemoteEnabled' => false, 'isPhpEnabled' => false])
            ->loadView('pdf.stock-movements', [
                'organization' => $organization,
                'rows' => $rows,
                'consumption' => $this->consumptionByUser($rows),
                'from' => ($filters['from'] ?? null)?->format('d.m.Y'),
                'to' => ($filters['to'] ?? null)?->format('d.m.Y'),
                'truncated' => $rows->count() >= self::MAX_ROWS,
                'generated_at' => now()->format('d.m.Y H:i'),
            ])->output();
    }
}
