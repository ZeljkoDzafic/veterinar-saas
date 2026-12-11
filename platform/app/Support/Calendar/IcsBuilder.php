<?php

namespace App\Support\Calendar;

use Carbon\CarbonInterface;

/** Minimal RFC 5545 single-event calendar. Times are written in UTC (no VTIMEZONE needed). */
class IcsBuilder
{
    public static function event(string $uid, CarbonInterface $start, CarbonInterface $end, string $summary, string $location = ''): string
    {
        $fmt = fn (CarbonInterface $d): string => $d->copy()->utc()->format('Ymd\THis\Z');
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Moj Veterinar//SR//',
            'CALSCALE:GREGORIAN',
            'BEGIN:VEVENT',
            'UID:'.self::escape($uid),
            'DTSTAMP:'.$fmt(now()),
            'DTSTART:'.$fmt($start),
            'DTEND:'.$fmt($end),
            'SUMMARY:'.self::escape($summary),
        ];
        if ($location !== '') {
            $lines[] = 'LOCATION:'.self::escape($location);
        }
        array_push($lines, 'END:VEVENT', 'END:VCALENDAR');

        return implode("\r\n", array_map([self::class, 'fold'], $lines))."\r\n";
    }

    public static function escape(string $text): string
    {
        return str_replace(["\\", ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\;', '\,', '\n', '\n', '\n'], $text);
    }

    private static function fold(string $line): string
    {
        $out = [];
        while (strlen($line) > 75) {
            $cut = 75;
            while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) {
                $cut--; // do not split a UTF-8 sequence
            }
            $out[] = substr($line, 0, $cut);
            $line = ' '.substr($line, $cut);
        }
        $out[] = $line;

        return implode("\r\n", $out);
    }
}
