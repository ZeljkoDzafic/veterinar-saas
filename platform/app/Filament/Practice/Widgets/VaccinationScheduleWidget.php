<?php

namespace App\Filament\Practice\Widgets;

use App\Filament\Practice\Resources\Animals\AnimalResource;
use App\Models\Vaccination;
use App\Support\Brand\Brand;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

/** Dashboard centrepiece: vaccination calendar strips, one per animal due in the next 60 days (or overdue). */
class VaccinationScheduleWidget extends Widget
{
    protected string $view = 'filament.practice.widgets.vaccination-schedule';

    protected static bool $isLazy = false;

    protected static ?int $sort = -10;

    protected int|string|array $columnSpan = 'full';

    /** @return Collection<int, array<string, mixed>> */
    public function getRows(): Collection
    {
        $start = now()->subMonths(5)->startOfMonth();
        $horizon = now()->addDays(60)->endOfDay();

        $animalIds = Vaccination::query()
            ->whereNotNull('next_due_at')
            ->where('next_due_at', '<=', $horizon)
            ->orderBy('next_due_at')
            ->limit(60)
            ->pluck('animal_id')
            ->unique()
            ->take(12);

        if ($animalIds->isEmpty()) {
            return collect();
        }

        return Vaccination::query()
            ->with(['animal.species', 'animal.owner'])
            ->whereIn('animal_id', $animalIds)
            ->where(fn ($q) => $q->where('administered_at', '>=', $start)->orWhere('next_due_at', '>=', $start))
            ->get()
            ->groupBy('animal_id')
            ->map(function (Collection $items) use ($start, $horizon) {
                $animal = $items->first()->animal;
                $cells = [];
                for ($i = 0; $i < 12; $i++) {
                    $m = $start->copy()->addMonths($i);
                    $key = $m->format('Y-m');
                    $given = $items->contains(fn ($v) => $v->administered_at?->format('Y-m') === $key);
                    $dueItems = $items->filter(fn ($v) => $v->next_due_at?->format('Y-m') === $key);
                    $state = $dueItems->isNotEmpty()
                        ? ($dueItems->contains(fn ($v) => $v->next_due_at->lte($horizon)) ? 'due' : 'plan')
                        : ($given ? 'done' : null);
                    $cells[] = ['label' => mb_strtoupper(mb_substr(trans('app.months_short')[(int) $m->format('n') - 1], 0, 1)), 'state' => $state, 'title' => trans('app.months_short')[(int) $m->format('n') - 1].' '.$m->format('Y')];
                }
                $next = $items->whereNotNull('next_due_at')->sortBy('next_due_at')->first();

                return [
                    'name' => $animal?->name ?? trans('app.unknown'),
                    'owner' => $animal?->owner?->getFullName(),
                    'type' => Brand::silhouette($animal?->species?->code),
                    'url' => $animal !== null ? AnimalResource::getUrl('view', ['record' => $animal]) : null,
                    'next' => $next?->next_due_at?->translatedFormat('j. M Y.'),
                    'overdue' => (bool) $next?->next_due_at?->isPast(),
                    'cells' => $cells,
                ];
            })
            ->values();
    }
}
