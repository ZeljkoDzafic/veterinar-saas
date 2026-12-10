<?php

namespace App\Domain\Inventory;

use App\Domain\Events\OutboxEventRecorder;
use App\Domain\Inventory\Exceptions\WithdrawalRuleNotVerifiedException;
use App\Models\Farm;
use App\Models\FarmHerd;
use App\Models\User;
use App\Models\WithdrawalConfirmation;
use App\Models\WithdrawalRuleCatalogue;
use Carbon\Carbon;

/**
 * VS-008: obračun i potvrda karence (withdrawal period) na gazdinstvu.
 *
 * Pravila dolaze iz verzionisanog kataloga. Nepoznata ili neaktivna verzija
 * kataloga nikad se tiho ne primjenjuje — veterinar je mora eksplicitno
 * provjeriti (ruleVersionVerified), i ta provjera se zapisuje uz potvrdu.
 * Rokovi za meso, mlijeko i jaja računaju se zasebno.
 */
class WithdrawalService
{
    public function __construct(private OutboxEventRecorder $outbox) {}

    public function confirmWithdrawal(
        string $organizationId,
        Farm $farm,
        array $data,
        User $confirmedBy,
        bool $ruleVersionVerified = false
    ): WithdrawalConfirmation {
        if ((string) $farm->organization_id !== $organizationId) {
            throw new \InvalidArgumentException('Gazdinstvo ne pripada ordinaciji.');
        }

        $herd = null;
        if (! empty($data['farm_herd_id'])) {
            $herd = FarmHerd::where('organization_id', $organizationId)
                ->where('farm_id', $farm->id)
                ->findOrFail($data['farm_herd_id']);
        }

        $administeredAt = Carbon::parse($data['administered_at']);
        $productKey = $data['product_key'];
        $ruleVersion = $data['rule_version'];

        $catalogue = WithdrawalRuleCatalogue::where('version', $ruleVersion)->first();
        $rule = $catalogue?->getRuleFor($productKey);
        $usable = $catalogue !== null && $catalogue->isUsable() && $rule !== null;

        if (! $usable && ! $ruleVersionVerified) {
            throw new WithdrawalRuleNotVerifiedException(
                "Verzija pravila '{$ruleVersion}' za proizvod '{$productKey}' nije poznata ili nije aktivna. Veterinar mora provjeriti pravilo prije potvrde."
            );
        }

        // Kad je verzija nepoznata, a veterinar je provjerio, rokovi dolaze iz
        // eksplicitnih dana u zahtjevu — nikad iz pretpostavke.
        $meatDays = $rule['meat_days'] ?? $data['meat_days'] ?? null;
        $milkDays = $rule['milk_days'] ?? $data['milk_days'] ?? null;
        $eggsDays = $rule['eggs_days'] ?? $data['eggs_days'] ?? null;

        if ($meatDays === null && $milkDays === null && $eggsDays === null) {
            throw new WithdrawalRuleNotVerifiedException(
                "Nema važećih dana karence za proizvod '{$productKey}' (verzija '{$ruleVersion}')."
            );
        }

        $confirmation = WithdrawalConfirmation::create([
            'organization_id' => $organizationId,
            'farm_id' => $farm->id,
            'farm_herd_id' => $herd?->id,
            'animal_id' => $data['animal_id'] ?? null,
            'product_key' => $productKey,
            'product_name' => $data['product_name'] ?? null,
            'rule_version' => $ruleVersion,
            'rule_version_verified' => $usable ? true : $ruleVersionVerified,
            'administered_at' => $administeredAt,
            'meat_until' => $meatDays !== null ? $administeredAt->copy()->addDays((int) $meatDays) : $administeredAt,
            'milk_until' => $milkDays !== null ? $administeredAt->copy()->addDays((int) $milkDays) : null,
            'eggs_until' => $eggsDays !== null ? $administeredAt->copy()->addDays((int) $eggsDays) : null,
            'confirmed_by' => $confirmedBy->id,
            'confirmed_at' => now(),
            'notes' => $data['notes'] ?? null,
        ]);

        $this->outbox->record(
            $organizationId,
            'withdrawal.confirmed',
            WithdrawalConfirmation::class,
            $confirmation->id,
            [
                'farm_id' => $farm->id,
                'product_key' => $productKey,
                'rule_version' => $ruleVersion,
                'meat_until' => $confirmation->meat_until->toIso8601String(),
                'milk_until' => $confirmation->milk_until?->toIso8601String(),
            ]
        );

        return $confirmation;
    }
}
