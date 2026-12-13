<?php

namespace App\Filament\Practice\Support;

use App\Domain\Pets\MicrochipLookup;
use App\Domain\Pets\Registry\AnimalRegistryService;
use App\Filament\Practice\Resources\AnimalResource;
use App\Models\Organization;
use App\Support\Tenancy\TenantContext;
use Filament\Notifications\Notification;

/**
 * E-05 UI: upozorenje na duplikat čipa pri unosu (NIKAD blokada) i rezultat pretrage po čipu. Prikazuje samo
 * životinje TEKUĆE ambulante i, za grupaciju, nazive sestrinskih jedinica (nikad podatke životinje ni vlasnika).
 */
final class MicrochipNotices
{
    /** Upozorenje pri unosu/izmjeni čipa; ne baca i ne sprečava snimanje. */
    public static function duplicateWarning(?string $chip, ?int $exceptAnimalId = null): void
    {
        $organization = self::organization();
        $lookup = app(MicrochipLookup::class);
        if ($organization === null || ! filled($chip) || $lookup->normalize((string) $chip) === null) {
            return;
        }

        $warnings = $lookup->duplicateWarnings($organization, (string) $chip, $exceptAnimalId);
        $lines = [];
        if ($warnings['in_practice'] > 0) {
            $lines[] = __('registry.duplicate.in_practice', ['count' => $warnings['in_practice']]);
        }
        foreach ($warnings['in_group'] as $unit) {
            $lines[] = __('registry.duplicate.in_group', ['unit' => $unit['name'], 'city' => $unit['city'] ?? '-']);
        }
        if ($lines !== []) {
            Notification::make()->warning()->title(__('registry.duplicate.title'))->body(implode("\n", $lines).'  '.__('registry.duplicate.not_blocking'))->persistent()->send();
        }
    }

    /** Pretraga po čipu (modal akcija na listi životinja). */
    public static function search(string $input): void
    {
        $organization = self::organization();
        $lookup = app(MicrochipLookup::class);
        $chip = $lookup->normalize($input);
        if ($organization === null || $chip === null) {
            Notification::make()->danger()->title(__('registry.search.invalid'))->send();

            return;
        }

        $lines = [];
        foreach ($lookup->inPractice($chip) as $animal) {
            $lines[] = __('registry.search.in_practice', ['name' => $animal->name, 'url' => AnimalResource::getUrl('view', ['record' => $animal])]);
        }
        foreach ($lookup->inGroup($organization, $chip) as $unit) {
            $lines[] = __('registry.search.in_group', ['unit' => $unit['name'], 'city' => $unit['city'] ?? '-']);
        }
        if (! app(AnimalRegistryService::class)->available()) {
            $lines[] = __('registry.search.registry_unavailable');
        }
        if ($lines === [] || (count($lines) === 1 && ! app(AnimalRegistryService::class)->available())) {
            array_unshift($lines, __('registry.search.none'));
        }

        Notification::make()->title(__('registry.search.title'))->body(implode("\n", $lines))->persistent()->send();
    }

    private static function organization(): ?Organization
    {
        $id = app(TenantContext::class)->getTenantId();

        return $id === null ? null : Organization::query()->find($id);
    }
}
