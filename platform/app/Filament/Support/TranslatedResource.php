<?php

namespace App\Filament\Support;

use Illuminate\Support\Str;

/**
 * Nazivi resursa u bočnom meniju, naslovima i dugmadima dolaze iz `lang/*\/resources.php` (zadano
 * srpski latinica), a ne iz engleskog naziva klase koji Filament inače izvede. Ključ je naziv klase
 * bez sufiksa "Resource" u snake_case (AnesthesiaRecordResource -> anesthesia_record). Resurs koji sam
 * definiše `getModelLabel()`/`getPluralModelLabel()` zadržava svoje.
 */
trait TranslatedResource
{
    use HidesWarehouseNavigation;

    public static function getModelLabel(): string
    {
        return static::resourceLabel('one') ?? parent::getModelLabel();
    }

    public static function getPluralModelLabel(): string
    {
        return static::resourceLabel('many') ?? parent::getPluralModelLabel();
    }

    private static function resourceLabel(string $form): ?string
    {
        $key = 'resources.'.Str::snake(Str::beforeLast(class_basename(static::class), 'Resource')).'.'.$form;

        return trans()->has($key) ? __($key) : null;
    }
}
