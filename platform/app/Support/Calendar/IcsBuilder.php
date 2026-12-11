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

    /**
     * @param  list<array{uid: string, start: CarbonInterface, end: CarbonInterface, summary: string, location?: string}>  $events
     */
    public static function calendar(array $events): string
    {
        $fmt = fn (CarbonInterface $d): string => $d->copy()->utc()->format('Ymd\THis\Z');
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Moj Veterinar//SR//', 'CALSCALE:GREGORIAN', 'X-WR-CALNAME:Moj Veterinar'];
        foreach ($events as $e) {
            array_push($lines, 'BEGIN:VEVENT', 'UID:'.self::escape($e['uid']), 'DTSTAMP:'.$fmt(now()),
                'DTSTART:'.$fmt($e['start']), 'DTEND:'.$fmt($e['end']), 'SUMMARY:'.self::escape($e['summary']));
            if (($e['location'] ?? '') !== '') {
                $lines[] = 'LOCATION:'.self::escape($e['location']);
            }
            $lines[] = 'END:VEVENT';
        }
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map([self::class, 'fold'], $lines))."\r\n";
    }

    public static function escape(string $text): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\;', '\,', '\n', '\n', '\n'], $text);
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
