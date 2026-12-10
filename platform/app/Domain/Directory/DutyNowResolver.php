<?php

namespace App\Domain\Directory;

use App\Support\Privacy\OrganizationRunner;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Koje ambulante su SADA dežurne (`emergency_duty_shifts`). Čita se u kontekstu svake ambulante
 * posebno (RLS), pa radi i za javni upit bez tenanta. Smjena koja prelazi ponoć (kraj <= početak,
 * i `24h`) računa se od datuma smjene do sljedećeg dana; provjeravaju se smjene od jučer i danas.
 *
 * Vrijeme smjene se tumači u vremenskoj zoni aplikacije (`app.timezone`); zona po ambulanti ne
 * postoji u šemi (NEPOTVRĐENO za ambulante u drugim zonama). Nikad ne prima ni ne bilježi
 * koordinate. Odgovor "dežuran" se ne smije keširati (no-store u kontroleru).
 */
class DutyNowResolver
{
    public function __construct(private readonly OrganizationRunner $runner) {}

    /**
     * @param  list<int>  $organizationIds
     * @return array<int, bool> organization_id => dežuran sada
     */
    public function resolve(array $organizationIds, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now((string) config('app.timezone', 'UTC'));
        $out = [];

        foreach (array_unique($organizationIds) as $organizationId) {
            $out[$organizationId] = $this->runner->run($organizationId, fn () => $this->onDuty($organizationId, $now));
        }

        return $out;
    }

    public function isOnDuty(int $organizationId, ?CarbonImmutable $now = null): bool
    {
        return $this->resolve([$organizationId], $now)[$organizationId] ?? false;
    }

    private function onDuty(int $organizationId, CarbonImmutable $now): bool
    {
        $shifts = DB::table('emergency_duty_shifts')
            ->where('organization_id', $organizationId)
            ->whereIn('date', [$now->toDateString(), $now->subDay()->toDateString()])
            ->get(['date', 'start_time', 'end_time']);

        foreach ($shifts as $shift) {
            $date = substr((string) $shift->date, 0, 10);
            $start = CarbonImmutable::parse($date.' '.$shift->start_time, $now->getTimezone());
            $end = CarbonImmutable::parse($date.' '.$shift->end_time, $now->getTimezone());

            if ($end <= $start) {
                $end = $end->addDay();
            }

            if ($now >= $start && $now < $end) {
                return true;
            }
        }

        return false;
    }
}
