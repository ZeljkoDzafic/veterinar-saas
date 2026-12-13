<?php

namespace App\Filament\Support;

use App\Domain\Billing\Plans\PlanException;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;

/**
 * Za Filament CreateRecord stranice: limit plana (D-01, iza zastavice `plan_entitlements`) se provodi u model `creating`
 * događaju; ovdje se izuzetak pretvara u obavijest umjesto HTTP 500 i forma se zaustavlja (`halt`).
 */
final class PlanLimitGuard
{
    /**
     * @param  callable(): Model  $create
     * @param  callable(): void  $halt  zaustavlja stranicu (Filament `$this->halt()`)
     */
    public static function run(callable $create, callable $halt): Model
    {
        try {
            return $create();
        } catch (PlanException $e) {
            Notification::make()->danger()->title(__('plans.errors.blocked_title'))->body($e->getMessage())->send();
            $halt();

            throw $e;
        }
    }
}
