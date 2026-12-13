<?php

namespace App\Filament\Support;

use App\Domain\Billing\Plans\PlanException;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;

/**
 * Za Filament CreateRecord stranice: limit plana (D-01, iza zastavice `plan_entitlements`) se provodi u model `creating`
 * događaju; ovdje se izuzetak pretvara u obavijest umjesto HTTP 500.
 */
trait HaltsOnPlanLimit
{
    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            return parent::handleRecordCreation($data);
        } catch (PlanException $e) {
            Notification::make()->danger()->title(__('plans.errors.blocked_title'))->body($e->getMessage())->send();

            $this->halt();

            throw $e;
        }
    }
}
