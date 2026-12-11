<?php

namespace App\Domain\Scheduling;

use App\Models\Appointment;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Statistika termina po statusu za tekucu organizaciju (RLS kontekst; Appointment ima TenantScope).
 * Samo brojevi: nema podataka o vlasnicima, zivotinjama ni razlozima otkazivanja.
 */
class AppointmentStatusStatistics
{
    /**
     * @return array{total: int, by_status: array<string, int>, cancelled_total: int, no_show_rate: float, slot_exceeded_rate: float}
     */
    public function between(CarbonInterface $from, CarbonInterface $to, int|string|null $practitionerId = null): array
    {
        $rows = Appointment::query()
            ->whereBetween('starts_at', [$from, $to])
            ->when($practitionerId !== null, fn ($q) => $q->where('practitioner_id', $practitionerId))
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $byStatus = [];
        foreach (AppointmentStatuses::ALL as $status) {
            $byStatus[$status] = (int) ($rows[$status] ?? 0);
        }

        $total = array_sum($byStatus);
        $cancelled = array_sum(array_intersect_key($byStatus, array_flip(AppointmentStatuses::CANCELLED_KINDS)));
        // Udjeli se racunaju nad terminima koji su stvarno trebali biti odrzani (bez otkazanih).
        $held = max(0, $total - $cancelled);

        return [
            'total' => $total,
            'by_status' => $byStatus,
            'cancelled_total' => $cancelled,
            'no_show_rate' => $held > 0 ? round($byStatus[AppointmentStatuses::NO_SHOW] / $held * 100, 1) : 0.0,
            'slot_exceeded_rate' => $held > 0 ? round($byStatus[AppointmentStatuses::SLOT_EXCEEDED] / $held * 100, 1) : 0.0,
        ];
    }
}
