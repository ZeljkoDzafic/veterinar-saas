<?php

namespace App\Domain\Scheduling;

use App\Models\Appointment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Podaci za kalendarski prikaz osoblja (dan / sedmica / mjesec). Cita Appointment kroz TenantScope
 * i RLS (samo tekuca organizacija). Sedmica pocinje ponedjeljkom. Ne vraca podatke o vlasniku.
 */
class StaffCalendar
{
    public const VIEWS = ['day', 'week', 'month'];

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} granice upita (krajnji trenutak ukljucen) */
    public function range(string $view, CarbonImmutable $anchor): array
    {
        return match ($this->normalize($view)) {
            'day' => [$anchor->startOfDay(), $anchor->endOfDay()],
            'week' => [$anchor->startOfWeek(), $anchor->endOfWeek()],
            default => [$anchor->startOfMonth()->startOfWeek(), $anchor->endOfMonth()->endOfWeek()],
        };
    }

    /** @return list<CarbonImmutable> dani koje prikaz iscrtava */
    public function days(string $view, CarbonImmutable $anchor): array
    {
        [$start, $end] = $this->range($view, $anchor);
        $days = [];
        for ($day = $start->startOfDay(); $day <= $end; $day = $day->addDay()) {
            $days[] = $day;
        }

        return $days;
    }

    public function shift(string $view, CarbonImmutable $anchor, int $direction): CarbonImmutable
    {
        $step = $direction >= 0 ? 1 : -1;

        return match ($this->normalize($view)) {
            'day' => $anchor->addDays($step),
            'week' => $anchor->addWeeks($step),
            default => $anchor->addMonthsNoOverflow($step),
        };
    }

    /**
     * Termini po datumu (Y-m-d), poredani po vremenu.
     *
     * @return Collection<string, Collection<int, array<string, mixed>>>
     */
    public function appointmentsByDay(string $view, CarbonImmutable $anchor, int|string|null $practitionerId = null, bool $includeFreed = false): Collection
    {
        [$start, $end] = $this->range($view, $anchor);

        return Appointment::query()
            ->with(['animal:id,name', 'service:id,name', 'practitioner:id,first_name,last_name,title'])
            ->whereBetween('starts_at', [$start, $end])
            ->when($practitionerId !== null && $practitionerId !== '', fn ($q) => $q->where('practitioner_id', $practitionerId))
            ->when(! $includeFreed, fn ($q) => $q->whereNotIn('status', AppointmentStatuses::FREEING))
            ->orderBy('starts_at')
            ->get()
            ->map(fn (Appointment $a) => [
                'id' => $a->id,
                'date' => $a->starts_at->format('Y-m-d'),
                'start' => $a->starts_at->format('H:i'),
                'end' => $a->ends_at->format('H:i'),
                'animal' => (string) $a->animal?->name,
                'service' => (string) $a->service?->name,
                'practitioner' => $a->practitioner?->getFullName(),
                'status' => (string) $a->status,
                'status_label' => AppointmentStatuses::label((string) $a->status),
            ])
            ->groupBy('date');
    }

    public function normalize(string $view): string
    {
        return in_array($view, self::VIEWS, true) ? $view : 'week';
    }
}
