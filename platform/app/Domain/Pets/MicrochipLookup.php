<?php

declare(strict_types=1);

namespace App\Domain\Pets;

use App\Domain\Clinical\AnimalChartService;
use App\Models\Animal;
use App\Models\Organization;
use App\Support\Tenancy\SystemContext;
use Illuminate\Support\Facades\DB;

/**
 * E-05: pretraga životinje po mikročipu i detekcija duplikata, bez curenja drugih ambulanti.
 *
 *  - `inPractice()`: pun zapis, ali samo u TEKUĆOJ ambulanti (RLS i TenantScope; ovdje nema SystemContext-a).
 *  - `inGroup()`: za ambulantu u grupaciji, samo ČINJENICA da sestrinska jedinica ima životinju sa istim čipom
 *    (naziv, tip i grad jedinice, nikad životinja, vlasnik ni karton). Samostalna ambulanta nema ništa izvan sebe.
 *  - Duplikat je UPOZORENJE, ne blokada: isti čip se zaista može pojaviti (greška unosa, prijenos, ponovna registracija),
 *    pa odluku donosi čovjek. Jedinstvenost među ambulantama nije nametnuta (nacionalni registar je odluka, vidi E-05).
 * Provjera kontrolnog zbira se NE radi: broj ISO 11784/11785 od 15 cifara nema standardnu kontrolnu cifru.
 */
final class MicrochipLookup
{
    public function normalize(string $input): ?string
    {
        return AnimalChartService::normalizeMicrochip($input);
    }

    /** @return list<Animal> životinje sa čipom u tekućoj ambulanti (RLS) */
    public function inPractice(string $microchip, ?int $exceptAnimalId = null): array
    {
        $normalized = $this->normalize($microchip);
        if ($normalized === null) {
            return [];
        }

        return Animal::query()->where('microchip', $normalized)->whereNull('deleted_at')
            ->when($exceptAnimalId !== null, fn ($q) => $q->where('id', '!=', $exceptAnimalId))
            ->orderBy('id')->limit(20)->get()->all();
    }

    /**
     * Sestrinske jedinice iste grupacije koje imaju životinju sa čipom.
     *
     * @return list<array{name: string, type: string, city: ?string}>
     */
    public function inGroup(Organization $organization, string $microchip): array
    {
        $normalized = $this->normalize($microchip);
        $root = match (true) {
            $organization->organization_type === Organization::TYPE_HEADQUARTERS => (int) $organization->getKey(),
            in_array($organization->organization_type, Organization::TYPE_UNITS, true) && $organization->parent_id !== null => (int) $organization->parent_id,
            default => null,
        };
        if ($normalized === null || $root === null) {
            return [];
        }

        return SystemContext::run(fn (): array => DB::table('organizations as o')
            ->whereNull('o.deleted_at')
            ->where('o.id', '!=', $organization->getKey())
            ->where(fn ($q) => $q->where('o.id', $root)->orWhere('o.parent_id', $root))
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('animals as a')
                ->whereColumn('a.organization_id', 'o.id')->where('a.microchip', $normalized)->whereNull('a.deleted_at'))
            ->orderBy('o.name')->limit(25)
            ->get(['o.name', 'o.organization_type', 'o.city'])
            ->map(fn ($o) => ['name' => (string) $o->name, 'type' => (string) $o->organization_type, 'city' => $o->city])
            ->all());
    }

    /**
     * Upozorenja za unos/izmjenu čipa (prazno = nema duplikata).
     *
     * @return array{in_practice: int, in_group: list<array{name: string, type: string, city: ?string}>}
     */
    public function duplicateWarnings(Organization $organization, string $microchip, ?int $exceptAnimalId = null): array
    {
        return [
            'in_practice' => count($this->inPractice($microchip, $exceptAnimalId)),
            'in_group' => $this->inGroup($organization, $microchip),
        ];
    }
}
