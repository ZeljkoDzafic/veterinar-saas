<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Livestock\WithdrawalStatus;
use App\Models\Farm;
use App\Models\FarmHerd;
use App\Models\HerdAnimal;
use App\Models\HerdHealthEvent;
use App\Models\ReproductiveEvent;
use App\Models\WithdrawalConfirmation;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Vlasnik-stocar vidi samo SVOJA gazdinstva (farms.owner_id): stada, grla, zdravstvene i reproduktivne
 * dogadjaje i karencu. Izolaciju drzi owner-scoped RLS (migracija 0033); upiti ovdje su drugi sloj.
 * Karenca: datume upisuje veterinar; prikaz je pomoc, ne pravni savjet.
 */
class LivestockController extends PortalController
{
    private const LIMIT = 200;

    public function farms(Request $request): JsonResponse
    {
        $this->owner($request);

        /** @var Collection<int, Farm> $farms */
        $farms = Farm::query()->with('herds.species')->where('is_active', true)->orderBy('name')->limit(self::LIMIT)->get();

        return response()->json(['data' => $farms->map(fn (Farm $f) => [
            'id' => $f->id,
            'name' => $f->name,
            'address' => $f->address,
            'city' => $f->city,
            'herds' => $f->herds->where('is_active', true)->map(fn (FarmHerd $h) => [
                'id' => $h->id,
                'name' => $h->name,
                'species' => $h->species?->getLocalizedName(),
                'head_count' => $h->head_count,
            ])->values(),
        ])->values()]);
    }

    public function animals(Request $request, string $farmId): JsonResponse
    {
        $this->owner($request);
        $farm = Farm::query()->findOrFail($farmId);

        /** @var Collection<int, HerdAnimal> $rows */
        $rows = HerdAnimal::query()->with(['species', 'herd'])->where('farm_id', $farm->id)
            ->when($request->filled('herd_id'), fn ($q) => $q->where('farm_herd_id', $request->integer('herd_id')))
            ->orderBy('ear_tag')->limit(self::LIMIT)->get();

        return response()->json(['data' => $rows->map(fn (HerdAnimal $a) => [
            'id' => $a->id,
            'ear_tag' => $a->ear_tag,
            'secondary_id' => $a->secondary_id,
            'species' => $a->species?->getLocalizedName(),
            'herd' => $a->herd?->name,
            'sex' => $a->sex,
            'birth_date' => $a->birth_date?->toDateString(),
            'location' => $a->location,
            'status' => $a->status,
        ])->values()]);
    }

    public function healthEvents(Request $request, string $farmId): JsonResponse
    {
        $owner = $this->owner($request);
        $farm = Farm::query()->findOrFail($farmId);

        /** @var Collection<int, HerdHealthEvent> $rows */
        $rows = HerdHealthEvent::query()->with(['herd', 'herdAnimal'])->where('farm_id', $farm->id)
            ->when($request->filled('type'), fn ($q) => $q->where('event_type', $request->string('type')))
            ->orderByDesc('performed_at')->limit(self::LIMIT)->get();

        $this->audit($owner, 'portal.herd_health_read', ['farm_id' => $farm->id, 'count' => $rows->count()]);

        return response()->json(['data' => $rows->map(fn (HerdHealthEvent $e) => [
            'id' => $e->id,
            'type' => $e->event_type,
            'title' => $e->title,
            'product_name' => $e->product_name,
            'herd' => $e->herd?->name,
            'ear_tag' => $e->herdAnimal?->ear_tag,
            'performed_at' => $e->performed_at,
            'performed_by' => $e->performed_by_name,
            'next_due_at' => $e->next_due_at?->toDateString(),
            'report' => $e->notes,
        ])->values()]);
    }

    public function reproductiveEvents(Request $request, string $farmId): JsonResponse
    {
        $this->owner($request);
        $farm = Farm::query()->findOrFail($farmId);

        /** @var Collection<int, ReproductiveEvent> $rows */
        $rows = ReproductiveEvent::query()->with('herdAnimal')->where('farm_id', $farm->id)
            ->orderByDesc('event_date')->limit(self::LIMIT)->get();

        return response()->json(['data' => $rows->map(fn (ReproductiveEvent $e) => [
            'id' => $e->id,
            'type' => $e->event_type,
            'ear_tag' => $e->herdAnimal?->ear_tag,
            'event_date' => $e->event_date->toDateString(),
            'expected_calving_date' => $e->expected_calving_date?->toDateString(),
            'outcome' => $e->outcome,
            'sire_info' => $e->sire_info,
            'notes' => $e->notes,
        ])->values()]);
    }

    public function withdrawals(Request $request): JsonResponse
    {
        $owner = $this->owner($request);
        $now = now();

        /** @var list<array<string, mixed>> $rows */
        $rows = [];
        /** @var Collection<int, WithdrawalConfirmation> $confirmations */
        $confirmations = WithdrawalConfirmation::query()->orderByDesc('administered_at')->limit(self::LIMIT)->get();
        foreach ($confirmations as $c) {
            $described = WithdrawalStatus::describe($c, $now);
            if (! $request->boolean('active') || $described['active'] === true) {
                $rows[] = $described;
            }
        }

        $this->audit($owner, 'portal.withdrawals_read', ['count' => count($rows)]);

        return response()->json([
            'data' => $rows,
            'disclaimer' => __('owner_portal.withdrawal_disclaimer'),
        ]);
    }
}
