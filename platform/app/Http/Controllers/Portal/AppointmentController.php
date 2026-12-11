<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Scheduling\WaitlistService;
use App\Models\Appointment;
use App\Support\Calendar\IcsBuilder;
use App\Support\Privacy\OrganizationRunner;
use App\Support\Tenancy\SystemContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The owner's own appointments (mobile client contract, P7). Reads run under owner-scoped RLS; the
 * only write (self-cancel) first proves ownership through that same scoped read, then performs a
 * minimal update in the system role because the owner policies deliberately grant no UPDATE on
 * appointments or their resource reservations.
 */
class AppointmentController extends PortalController
{
    public function index(Request $request): JsonResponse
    {
        $this->owner($request);

        $query = Appointment::query()->with(['service', 'practitioner', 'animal']);
        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }
        if ($request->filled('from')) {
            $query->where('starts_at', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->where('starts_at', '<=', $request->date('to'));
        }
        /** @var Collection<int, Appointment> $rows */
        $rows = $query->orderByDesc('starts_at')->limit(200)->get();

        return response()->json(['data' => $rows->map(fn (Appointment $a) => $this->summary($a))->values()]);
    }

    public function cancel(Request $request, string $id): JsonResponse
    {
        $owner = $this->owner($request);
        $reason = (string) ($request->validate(['reason' => 'nullable|string|max:200'])['reason'] ?? 'owner_portal');

        $appointment = Appointment::query()->findOrFail($id); // RLS: only the owner's own row
        $minHours = (int) config('portal.appointments.cancel_min_hours', 2);

        if (! in_array($appointment->status, ['requested', 'confirmed'], true)
            || $appointment->starts_at === null
            || $appointment->starts_at->lt(now()->addHours($minHours))) {
            return response()->json(['message' => 'Termin se više ne može otkazati putem portala. Pozovite ambulantu.'], 422);
        }

        SystemContext::run(function () use ($appointment, $owner, $reason) {
            Appointment::withoutGlobalScopes()->whereKey($appointment->id)->where('owner_id', $owner->id)->update([
                'status' => 'cancelled', 'cancelled_at' => now(), 'cancellation_reason' => mb_substr($reason, 0, 200), 'updated_at' => now(),
            ]);
            $appointment->resourceReservations()->withoutGlobalScopes()->update(['is_active' => false]);
        });
        $this->offerFreedSlot($appointment);
        $this->audit($owner, 'portal.appointment_cancelled', ['appointment_id' => $appointment->id]);

        return response()->json(['message' => 'Termin je otkazan.']);
    }

    public function ics(Request $request, string $id): Response
    {
        $this->owner($request);
        $appointment = Appointment::query()->with(['service', 'animal', 'organization'])->findOrFail($id);

        return response(IcsBuilder::event(
            uid: 'appointment-'.$appointment->id.'@mojveterinar',
            start: $appointment->starts_at,
            end: $appointment->ends_at ?? $appointment->starts_at->copy()->addMinutes(30),
            summary: ($appointment->service?->name ?? 'Termin').' - '.($appointment->animal?->name ?? ''),
            location: trim(($appointment->organization?->name ?? '').' '.($appointment->organization?->address ?? '')),
        ), 200, ['Content-Type' => 'text/calendar; charset=utf-8', 'Cache-Control' => 'no-store']);
    }

    /** @return array<string, mixed> */
    private function summary(Appointment $a): array
    {
        return [
            'id' => $a->id,
            'status' => $a->status,
            'starts_at' => $a->starts_at,
            'ends_at' => $a->ends_at,
            'service' => $a->service?->name,
            'animal' => $a->animal?->name,
            'practitioner' => $a->practitioner?->getFullName(),
        ];
    }

    /** The freed slot is offered to the waiting list; the offer needs the practice context, not the owner one. */
    private function offerFreedSlot(Appointment $appointment): void
    {
        try {
            app(OrganizationRunner::class)->run((int) $appointment->organization_id, fn () => app(WaitlistService::class)->offerFreed($appointment));
        } catch (\Throwable $e) {
            report($e); // never fail the cancellation because of the waiting list
        }
    }
}
