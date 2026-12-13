<?php

declare(strict_types=1);

namespace App\Domain\Billing\Plans;

/** Funkcija nije uključena u plan ambulante (D-01). */
final class FeatureNotInPlanException extends PlanException
{
    public function __construct(public readonly string $feature, public readonly string $planCode)
    {
        $name = __('plans.features.'.$feature);
        $plan = __('plans.names.'.$planCode);
        parent::__construct((string) __('plans.errors.feature_missing', [
            'feature' => is_string($name) ? $name : $feature,
            'plan' => is_string($plan) && $plan !== 'plans.names.'.$planCode ? $plan : $planCode,
        ]));
    }

    public function errorCode(): string
    {
        return 'plan_feature_missing';
    }
}
