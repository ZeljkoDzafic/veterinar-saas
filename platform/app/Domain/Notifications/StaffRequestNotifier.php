<?php

namespace App\Domain\Notifications;

use App\Mail\StaffAppointmentRequestMail;
use App\Models\Appointment;
use App\Models\Organization;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * TB-15: staff are told that a new appointment request arrived from the owner portal or the public booking
 * form, so a `requested` appointment does not wait unseen. E-mail goes to the practice's `org_admin` and
 * `reception` users (opt out per practice: `organizations.settings.notifications.appointment_requested = false`).
 * The body names the service, the time and the source, never the owner, the animal or the reason (no
 * personal or clinical data in mail), plus a link to the panel. Never fails the booking itself.
 * Runs inside the practice's RLS context (users and roles are visible for the current organization).
 */
class StaffRequestNotifier
{
    public const ROLES = ['org_admin', 'reception'];

    public function appointmentRequested(Appointment $appointment, string $source): int
    {
        try {
            $organization = Organization::query()->find($appointment->organization_id);
            if ($organization === null || ($organization->settings['notifications']['appointment_requested'] ?? true) === false) {
                return 0;
            }

            $recipients = $this->recipients(intval($appointment->organization_id));
            if ($recipients === []) {
                return 0;
            }

            $appointment->loadMissing('service');
            $mail = new StaffAppointmentRequestMail(
                data_get($appointment, 'service.name', '-'),
                $appointment->starts_at->format('d.m.Y. H:i'),
                $source,
                url('/practice/appointments?tableFilters[status][value]=requested'),
            );
            foreach ($recipients as $email) {
                Mail::to($email)->send($mail);
            }

            return count($recipients);
        } catch (Throwable $e) {
            report($e);

            return 0;
        }
    }

    /** @return list<string> */
    public function recipients(int $organizationId): array
    {
        /** @var list<string> $emails */
        $emails = DB::table('users')
            ->whereIn('id', DB::table('user_roles')
                ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                ->where('user_roles.organization_id', $organizationId)
                ->whereIn('roles.key', self::ROLES)
                ->select('user_roles.user_id'))
            ->where('status', 'active')->whereNull('deleted_at')->whereNotNull('email')
            ->orderBy('id')->pluck('email')->unique()->values()->all();

        return $emails;
    }
}
