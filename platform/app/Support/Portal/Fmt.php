<?php

namespace App\Support\Portal;

use Carbon\Carbon;
use Illuminate\Support\Facades\Lang;

/** Date formatting for portal pages: API ISO strings in, app-timezone display strings out. */
final class Fmt
{
    public static function date(mixed $value): string
    {
        $c = self::parse($value);

        return $c === null ? '-' : $c->format('d.m.Y.');
    }

    public static function dateTime(mixed $value): string
    {
        $c = self::parse($value);

        return $c === null ? '-' : $c->format('d.m.Y. H:i');
    }

    public static function parse(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }
        try {
            return Carbon::parse((string) $value)->setTimezone((string) config('app.timezone', 'UTC'));
        } catch (\Throwable) {
            return null;
        }
    }

    /** Translated label for an enum-like value (`portal_web.<group>.<value>`), the raw value when unknown. */
    public static function label(string $group, mixed $value): string
    {
        $value = (string) $value;
        $key = 'portal_web.'.$group.'.'.$value;

        return Lang::has($key) ? (string) __($key) : $value;
    }

    /** Whole days from today to a date (negative = overdue). */
    public static function daysTo(mixed $value): ?int
    {
        $c = self::parse($value);

        return $c === null ? null : (int) now()->startOfDay()->diffInDays($c->startOfDay(), false);
    }
}
