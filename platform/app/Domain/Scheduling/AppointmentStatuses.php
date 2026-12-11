<?php

namespace App\Domain\Scheduling;

/**
 * Statusi termina i dozvoljeni prelazi (TD Aneks 3, 2.5). Jedini izvor istine za imena statusa:
 * kolona je varchar sa CHECK-om (migracija 0040_01_01_000003), a ovdje se opisuje znacenje.
 *
 *  - slot_exceeded       "probijen termin": pregled je poceo ili je pacijent prijavljen, a vrijeme
 *                        termina je isteklo prije zavrsetka. Automatski ga postavlja
 *                        `appointments:mark-slot-exceeded`; pregled se i dalje moze zavrsiti.
 *  - cancelled           otkazao klijent (bez posebnog razloga)
 *  - cancelled_justified opravdano otkazano (klijent je otkazao uz opravdan razlog)
 *  - cancelled_by_vet    otkazano od strane veterinara
 *  - no_show             nepojavljivanje (postavlja se rucno)
 */
final class AppointmentStatuses
{
    public const REQUESTED = 'requested';

    public const HELD = 'held';

    public const CONFIRMED = 'confirmed';

    public const CHECKED_IN = 'checked_in';

    public const IN_PROGRESS = 'in_progress';

    public const COMPLETED = 'completed';

    public const CANCELLED = 'cancelled';

    public const NO_SHOW = 'no_show';

    public const SLOT_EXCEEDED = 'slot_exceeded';

    public const CANCELLED_JUSTIFIED = 'cancelled_justified';

    public const CANCELLED_BY_VET = 'cancelled_by_vet';

    public const ALL = [
        self::REQUESTED, self::HELD, self::CONFIRMED, self::CHECKED_IN, self::IN_PROGRESS, self::COMPLETED,
        self::CANCELLED, self::NO_SHOW, self::SLOT_EXCEEDED, self::CANCELLED_JUSTIFIED, self::CANCELLED_BY_VET,
    ];

    /** Sve vrste otkazivanja. */
    public const CANCELLED_KINDS = [self::CANCELLED, self::CANCELLED_JUSTIFIED, self::CANCELLED_BY_VET];

    /** Statusi koji oslobadjaju termin (ne blokiraju veterinara/prostoriju). */
    public const FREEING = [self::CANCELLED, self::CANCELLED_JUSTIFIED, self::CANCELLED_BY_VET, self::NO_SHOW];

    /** Zavrseni statusi: nema daljih prelaza. */
    public const TERMINAL = [self::COMPLETED, self::CANCELLED, self::CANCELLED_JUSTIFIED, self::CANCELLED_BY_VET, self::NO_SHOW];

    /** Termini koji su jos "zivi" (za brisanje naloga, pozive, kalendar). */
    public const ACTIVE = [self::REQUESTED, self::HELD, self::CONFIRMED, self::CHECKED_IN, self::IN_PROGRESS, self::SLOT_EXCEEDED];

    /** @var array<string, list<string>> */
    private const TRANSITIONS = [
        self::REQUESTED => [self::CONFIRMED, self::CANCELLED, self::CANCELLED_JUSTIFIED, self::CANCELLED_BY_VET],
        self::HELD => [self::CONFIRMED, self::CANCELLED, self::CANCELLED_JUSTIFIED, self::CANCELLED_BY_VET],
        self::CONFIRMED => [self::CHECKED_IN, self::IN_PROGRESS, self::NO_SHOW, self::CANCELLED, self::CANCELLED_JUSTIFIED, self::CANCELLED_BY_VET],
        self::CHECKED_IN => [self::IN_PROGRESS, self::SLOT_EXCEEDED, self::CANCELLED_JUSTIFIED, self::CANCELLED_BY_VET],
        self::IN_PROGRESS => [self::COMPLETED, self::SLOT_EXCEEDED, self::CANCELLED_BY_VET],
        self::SLOT_EXCEEDED => [self::COMPLETED, self::CANCELLED_BY_VET],
    ];

    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    /** @return list<string> */
    public static function allowedFrom(string $from): array
    {
        return self::TRANSITIONS[$from] ?? [];
    }

    /** @return array<string, string> status => lokalizovan naziv (redoslijed kao u ALL) */
    public static function labels(): array
    {
        $labels = [];
        foreach (self::ALL as $status) {
            $labels[$status] = self::label($status);
        }

        return $labels;
    }

    public static function label(string $status): string
    {
        $key = "scheduling.statuses.{$status}";
        $text = __($key);

        return $text === $key ? $status : (string) $text;
    }

    public static function isCancelled(string $status): bool
    {
        return in_array($status, self::CANCELLED_KINDS, true);
    }
}
