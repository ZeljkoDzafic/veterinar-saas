<?php

namespace App\Domain\Livestock;

use App\Models\WithdrawalConfirmation;
use Carbon\CarbonInterface;

/**
 * Prikaz karence za vlasnika. Rokove upisuje i potvrdjuje veterinar (WithdrawalService); ovdje se samo
 * poredi sa danasnjim trenutkom. Ovo je pomoc, ne pravni savjet ni garancija ispravnosti.
 */
class WithdrawalStatus
{
    /** @return array<string, mixed> */
    public static function describe(WithdrawalConfirmation $c, CarbonInterface $now): array
    {
        $line = fn (?CarbonInterface $until): ?array => $until === null ? null : [
            'until' => $until->toIso8601String(),
            'active' => $now->lt($until),
            'days_left' => $now->lt($until) ? (int) ceil($now->diffInHours($until, true) / 24) : 0,
        ];

        $meat = $line($c->meat_until);
        $milk = $line($c->milk_until);
        $eggs = $line($c->eggs_until);

        return [
            'id' => $c->id,
            'farm_id' => $c->farm_id,
            'farm_herd_id' => $c->farm_herd_id,
            'product_name' => $c->product_name ?? $c->product_key,
            'administered_at' => $c->administered_at->toIso8601String(),
            'meat' => $meat,
            'milk' => $milk,
            'eggs' => $eggs,
            'active' => ($meat['active'] ?? false) || ($milk['active'] ?? false) || ($eggs['active'] ?? false),
            'rule_version_verified' => $c->rule_version_verified,
            'notes' => $c->notes,
        ];
    }
}
