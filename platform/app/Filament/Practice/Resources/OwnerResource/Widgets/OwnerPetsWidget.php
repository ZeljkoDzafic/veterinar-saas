<?php

namespace App\Filament\Practice\Resources\OwnerResource\Widgets;

use App\Filament\Practice\Resources\AnimalResource;
use App\Models\Animal;
use App\Models\Owner;
use App\Support\Brand\Brand;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Owner card: every pet of this owner as an ID card with its next vaccination. */
class OwnerPetsWidget extends Widget
{
    protected static string $view = 'filament.practice.widgets.owner-pets';

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    public ?Model $record = null;

    /** @return Collection<int, array<string, mixed>> */
    public function getPets(): Collection
    {
        if (! $this->record instanceof Owner) {
            return collect();
        }

        return $this->record->animals()->with('species')->orderBy('name')->get()->map(function (Animal $a) {
            $next = $a->vaccinations()->whereNotNull('next_due_at')->orderBy('next_due_at')->first();

            return [
                'name' => $a->name,
                'species' => self::speciesName($a),
                'type' => Brand::silhouette($a->species?->code),
                'born' => $a->date_of_birth?->translatedFormat('j. M Y.'),
                'chip' => $a->microchip,
                'next' => $next?->next_due_at?->translatedFormat('j. M Y.'),
                'overdue' => (bool) $next?->next_due_at?->isPast(),
                'url' => AnimalResource::getUrl('view', ['record' => $a]),
            ];
        });
    }

    private static function speciesName(Animal $a): string
    {
        $names = (array) ($a->species?->name ?? []);

        return (string) ($names[app()->getLocale()] ?? $names['sr'] ?? $names['bs'] ?? reset($names) ?: trans('app.unknown'));
    }
}
