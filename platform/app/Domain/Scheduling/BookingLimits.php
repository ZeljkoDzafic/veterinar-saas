<?php

namespace App\Domain\Scheduling;

use App\Models\Appointment;
use App\Models\Organization;
use App\Models\Owner;
use Carbon\CarbonInterface;

/**
 * D-03: booking limits for anonymous online requests. Defaults come from config('booking.limits')
 * and can be overridden per practice in `organizations.settings.booking`. Returns a Serbian
 * (Latin) refusal message, or null when the request is within limits.
 */
class BookingLimits
{
    /** @return array{min_notice_hours: int, max_advance_days: int, max_pending_requests: int, max_active_per_phone: int} */
    public function for(Organization $org): array
    {
        $defaults = (array) config('booking.limits');
        $custom = (array) (($org->settings ?? [])['booking'] ?? []);

        return [
            'min_notice_hours' => max(0, (int) ($custom['min_notice_hours'] ?? $defaults['min_notice_hours'])),
            'max_advance_days' => max(1, (int) ($custom['max_advance_days'] ?? $defaults['max_advance_days'])),
            'max_pending_requests' => max(1, (int) ($custom['max_pending_requests'] ?? $defaults['max_pending_requests'])),
            'max_active_per_phone' => max(1, (int) ($custom['max_active_per_phone'] ?? $defaults['max_active_per_phone'])),
        ];
    }

    public function violation(Organization $org, CarbonInterface $startsAt, string $normalizedPhone): ?string
    {
        $limits = $this->for($org);

        if ($startsAt->lt(now()->addHours($limits['min_notice_hours']))) {
            return 'Termin se mora zakazati najmanje '.$limits['min_notice_hours'].' h unaprijed. Pozovite ambulantu.';
        }
        if ($startsAt->gt(now()->addDays($limits['max_advance_days']))) {
            return 'Termin se može zakazati najviše '.$limits['max_advance_days'].' dana unaprijed.';
        }
        if (Appointment::query()->where('status', 'requested')->count() >= $limits['max_pending_requests']) {
            return 'Ambulanta trenutno ne prima nove online zahtjeve. Pozovite ambulantu.';
        }

        $active = Appointment::query()->whereIn('status', ['requested', 'confirmed'])
            ->where('starts_at', '>', now())
            ->whereIn('owner_id', Owner::query()
                ->whereRaw("regexp_replace(phone, '[\\s\\-()]', '', 'g') = ?", [$normalizedPhone])->select('id'))
            ->count();
        if ($active >= $limits['max_active_per_phone']) {
            return 'Dostignut je najveći broj aktivnih termina za ovaj broj telefona. Pozovite ambulantu.';
        }

        return null;
    }
}
