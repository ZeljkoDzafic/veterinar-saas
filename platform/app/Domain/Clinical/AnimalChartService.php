<?php

namespace App\Domain\Clinical;

use App\Domain\Pets\Registry\AnimalRegistryService;
use App\Models\Animal;
use App\Models\AnimalAllergy;
use App\Models\AnimalWeight;
use App\Models\Owner;
use App\Support\Audit\AuditLogger;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * D-04: animal chart operations that are more than a form field: weight history, structured
 * allergies, microchip validation and ownership transfer. Everything runs inside one practice's
 * RLS context; ownership can only move to an owner of the SAME practice (a move to another practice
 * is the consent-based sharing flow, never a transfer).
 */
class AnimalChartService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** ISO 11784/11785 transponder number: exactly 15 digits (spaces/dashes tolerated on input). */
    public static function normalizeMicrochip(string $value): ?string
    {
        $digits = preg_replace('/[\s\-]/', '', $value) ?? '';

        return preg_match('/^\d{15}$/', $digits) === 1 ? $digits : null;
    }

    public function microchipInUse(string $normalized, ?int $exceptAnimalId = null): bool
    {
        return Animal::query()->where('microchip', $normalized)->whereNull('deleted_at')
            ->when($exceptAnimalId !== null, fn ($q) => $q->where('id', '!=', $exceptAnimalId))->exists();
    }

    public function recordWeight(Animal $animal, float $kg, CarbonInterface $measuredAt, ?int $userId = null): AnimalWeight
    {
        $row = AnimalWeight::create([
            'organization_id' => $animal->organization_id,
            'animal_id' => $animal->id,
            'weight_kg' => $kg,
            'measured_at' => $measuredAt->toDateString(),
            'recorded_by_user_id' => $userId,
        ]);

        // The animal row always shows the LATEST measurement (a back-dated entry does not overwrite it).
        if ($animal->weight_date === null || $measuredAt->toDateString() >= $animal->weight_date->toDateString()) {
            $animal->forceFill(['weight_kg' => $kg, 'weight_date' => $measuredAt->toDateString()])->save();
        }

        return $row;
    }

    /** @return Collection<int, AnimalWeight> oldest first, for a chart */
    public function weightHistory(Animal $animal): Collection
    {
        /** @var Collection<int, AnimalWeight> $rows */
        $rows = AnimalWeight::query()->where('animal_id', $animal->id)->orderBy('measured_at')->orderBy('id')->get();

        return $rows;
    }

    public function addAllergy(Animal $animal, string $allergen, ?string $reaction = null, string $severity = 'moderate', ?int $userId = null): AnimalAllergy
    {
        return AnimalAllergy::create([
            'organization_id' => $animal->organization_id,
            'animal_id' => $animal->id,
            'allergen' => $allergen,
            'reaction' => $reaction,
            'severity' => $severity,
            'noted_at' => now()->toDateString(),
            'recorded_by_user_id' => $userId,
        ]);
    }

    public function resolveAllergy(AnimalAllergy $allergy): void
    {
        $allergy->forceFill(['resolved_at' => now()])->save();
    }

    /** @return Collection<int, AnimalAllergy> */
    public function activeAllergies(Animal $animal): Collection
    {
        /** @var Collection<int, AnimalAllergy> $rows */
        $rows = AnimalAllergy::query()->where('animal_id', $animal->id)->whereNull('resolved_at')
            ->orderByRaw("case severity when 'severe' then 0 when 'moderate' then 1 else 2 end")->get();

        return $rows;
    }

    /**
     * Moves the animal to a new primary owner of the same practice. By default the previous owner
     * stays linked as a secondary owner (`keepPreviousAsSecondary`); otherwise the link is removed.
     */
    public function transferOwnership(Animal $animal, Owner $newOwner, ?int $userId = null, bool $keepPreviousAsSecondary = false): void
    {
        if ($newOwner->organization_id !== $animal->organization_id) {
            throw new \DomainException('new_owner_other_practice');
        }
        if ($newOwner->id === $animal->owner_id) {
            return;
        }
        $previous = $animal->owner_id;

        DB::transaction(function () use ($animal, $newOwner, $previous, $keepPreviousAsSecondary) {
            DB::table('owner_animal')->where('animal_id', $animal->id)->update(['is_primary' => false]);
            if (! $keepPreviousAsSecondary) {
                DB::table('owner_animal')->where('animal_id', $animal->id)->where('owner_id', $previous)->delete();
            } elseif (! DB::table('owner_animal')->where('animal_id', $animal->id)->where('owner_id', $previous)->exists()) {
                DB::table('owner_animal')->insert(['animal_id' => $animal->id, 'owner_id' => $previous, 'is_primary' => false, 'linked_at' => now()]);
            }
            DB::table('owner_animal')->updateOrInsert(
                ['animal_id' => $animal->id, 'owner_id' => $newOwner->id],
                ['is_primary' => true, 'linked_at' => now()],
            );
            $animal->forceFill(['owner_id' => $newOwner->id])->save();
        });

        $this->audit->record('animal.ownership_transferred', $animal, [
            'from_owner_id' => $previous, 'to_owner_id' => $newOwner->id, 'kept_previous' => $keepPreviousAsSecondary,
        ], userId: $userId);

        // E-05: prijava promjene vlasnika registru (fail-closed: bez registra se samo bilježi "preskočeno" za ručni korak).
        app(AnimalRegistryService::class)->reportOwnershipChange($animal->refresh(), 'transfer', $userId);
    }
}
