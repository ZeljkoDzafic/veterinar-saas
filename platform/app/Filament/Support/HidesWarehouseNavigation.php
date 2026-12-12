<?php

namespace App\Filament\Support;

use App\Support\Authorization\WarehouseOnlyRole;

/**
 * TG-10: korisnik sa ulogom `central_warehouse` ne vidi u bočnom meniju ništa osim zaliha. Middleware
 * (`RestrictWarehouseOnlyRole`) i dalje vraća 403 na direktan URL; ovo samo uklanja stavke iz menija.
 * Resursi i stranice zaliha preklapaju `visibleToWarehouseRole()`.
 */
trait HidesWarehouseNavigation
{
    public static function shouldRegisterNavigation(): bool
    {
        if (! static::visibleToWarehouseRole() && WarehouseOnlyRole::applies(auth()->user())) {
            return false;
        }

        return parent::shouldRegisterNavigation();
    }

    protected static function visibleToWarehouseRole(): bool
    {
        return false;
    }
}
