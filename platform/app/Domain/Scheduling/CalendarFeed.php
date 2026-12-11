<?php

namespace App\Domain\Scheduling;

use App\Models\Appointment;
use App\Models\Practitioner;
use App\Support\Calendar\IcsBuilder;
use App\Support\Privacy\OrganizationRunner;
use App\Support\Tenancy\SystemContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Subscribable ICS feed of one practitioner's upcoming appointments. Token in the URL, SHA-256 at
 * rest, rotation revokes. The feed carries the time, the service and the animal's name only: no
 * owner name, phone, e-mail or clinical content (a calendar app syncs it to third-party servers).
 */
class CalendarFeed
{
    public function __construct(private readonly OrganizationRunner $runner) {}

    /** @return string the plain token, shown ONCE */
    public function rotate(Practitioner $practitioner): string
    {
        $token = Str::random(48);
        DB::table('practitioners')->where('id', $practitioner->id)->update([
            'calendar_feed_token_hash' => hash('sha256', $token),
            'calendar_feed_rotated_at' => now(),
        ]);

        return $token;
    }

    public function revoke(Practitioner $practitioner): void
    {
        DB::table('practitioners')->where('id', $practitioner->id)->update(['calendar_feed_token_hash' => null]);
    }

    /** Resolves the token (system scope, ids only) and renders the feed inside that practice's context. */
    public function render(string $token): ?string
    {
        if (preg_match('/^[A-Za-z0-9]{48}$/', $token) !== 1) {
            return null;
        }
        $row = SystemContext::run(fn () => DB::table('practitioners')
            ->where('calendar_feed_token_hash', hash('sha256', $token))->whereNull('deleted_at')
            ->first(['id', 'organization_id']));
        if ($row === null) {
            return null;
        }

        return $this->runner->run((int) $row->organization_id, function () use ($row): string {
            /** @var Collection<int, Appointment> $appointments */
            $appointments = Appointment::query()->with(['service', 'animal'])
                ->where('practitioner_id', $row->id)->whereIn('status', ['requested', 'confirmed', 'checked_in'])
                ->whereBetween('starts_at', [now()->subDays(7), now()->addDays(90)])
                ->orderBy('starts_at')->limit(1000)->get();

            return IcsBuilder::calendar($appointments->map(fn (Appointment $a) => [
                'uid' => 'appointment-'.$a->id.'@mojveterinar',
                'start' => $a->starts_at,
                'end' => $a->ends_at ?? $a->starts_at->copy()->addMinutes(30),
                'summary' => ($a->status === 'requested' ? '(zahtjev) ' : '').($a->service?->name ?? 'Termin').' - '.($a->animal?->name ?? ''),
            ])->all());
        });
    }
}
