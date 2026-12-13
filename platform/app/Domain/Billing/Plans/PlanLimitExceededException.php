<?php

declare(strict_types=1);

namespace App\Domain\Billing\Plans;

/** Dodavanje bi prešlo limit plana (D-01). Nikad se ne baca dok je zastavica `plan_entitlements` isključena. */
final class PlanLimitExceededException extends PlanException
{
    public function __construct(public readonly string $limitKey, public readonly int $max, public readonly string $planCode)
    {
        $limit = __('plans.limits.'.$limitKey);
        $plan = __('plans.names.'.$planCode);
        parent::__construct((string) __('plans.errors.limit_reached', [
            'limit' => is_string($limit) ? $limit : $limitKey,
            'max' => $max,
            'plan' => is_string($plan) && $plan !== 'plans.names.'.$planCode ? $plan : $planCode,
        ]));
    }

    public function errorCode(): string
    {
        return 'plan_limit_reached';
    }
}
