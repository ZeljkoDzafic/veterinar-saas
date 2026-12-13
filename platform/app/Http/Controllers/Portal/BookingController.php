<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Billing\DepositsPackagesFeature;
use App\Domain\Scheduling\OwnerBookingException;
use App\Domain\Scheduling\OwnerBookingService;
use App\Models\Appointment;
use App\Models\AppointmentDeposit;
use App\Models\OwnerPackageRedemption;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Zakazivanje termina za prijavljenog vlasnika (spec 006, P0-8). Ambulanta dolazi iz verifikovanog
 * reda vlasnika, nikad iz zahtjeva; sav upis ide kroz OwnerBookingService (vlasnik nema RLS pravo
 * upisa u `appointments`). Otkazivanje je postojeći `POST /portal/appointments/{id}/cancel`.
 */
class BookingController extends PortalController
{
    public function __construct(private readonly OwnerBookingService $booking) {}

    public function services(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->booking->services($this->owner($request))]);
    }

    public function practitioners(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->booking->practitioners($this->owner($request))]);
    }

    public function slots(Request $request): JsonResponse
    {
        $owner = $this->owner($request);
        $v = $request->validate([
            'service_id' => ['required', 'integer'],
            'date_from' => ['required', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'practitioner_id' => ['nullable', 'integer'],
        ]);

        try {
            $result = $this->booking->slots($owner, (int) $v['service_id'], $v['date_from'], $v['date_to'] ?? null, isset($v['practitioner_id']) ? (int) $v['practitioner_id'] : null);
        } catch (OwnerBookingException $e) {
            return response()->json(['message' => $e->getMessage()], $e->status);
        }

        return response()->json(['data' => $result['slots'], 'meta' => ['service' => $result['service']]]);
    }

    public function store(Request $request): JsonResponse
    {
        $owner = $this->owner($request);
        $v = $request->validate([
            'animal_id' => ['required', 'integer'],
            'service_id' => ['required', 'integer'],
            'starts_at' => ['required', 'date', 'after:now'],
            'practitioner_id' => ['nullable', 'integer'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $appointment = $this->booking->book($owner, [
                'animal_id' => (int) $v['animal_id'],
                'service_id' => (int) $v['service_id'],
                'starts_at' => (string) $v['starts_at'],
                'practitioner_id' => isset($v['practitioner_id']) ? (int) $v['practitioner_id'] : null,
                'reason' => isset($v['reason']) ? (string) $v['reason'] : null,
            ]);
        } catch (OwnerBookingException $e) {
            return response()->json(['message' => $e->getMessage()], $e->status);
        }

        return response()->json(['data' => $this->summary($appointment)], 201);
    }

    /** @return array<string, mixed> */
    private function summary(Appointment $a): array
    {
        $deposit = $a->organization_id !== null && app(DepositsPackagesFeature::class)->enabledFor($a->organization_id)
            ? AppointmentDeposit::query()->where('appointment_id', $a->id)->first() : null;
        $redeemed = $deposit === null && $a->organization_id !== null && app(DepositsPackagesFeature::class)->enabledFor($a->organization_id)
            && OwnerPackageRedemption::query()->where('appointment_id', $a->id)->whereNull('reversed_at')->exists();

        return [
            'id' => $a->id,
            'status' => $a->status,
            'starts_at' => $a->starts_at,
            'ends_at' => $a->ends_at,
            'service' => $a->service?->name,
            'animal' => $a->animal?->name,
            'practitioner' => $a->practitioner?->getFullName(),
            // E-02 (only with the feature on): the deposit still to pay at reception, or the package session that was used
            'deposit' => $deposit === null ? null : ['amount' => $deposit->amount, 'currency' => $deposit->currency, 'status' => $deposit->status, 'due_at' => $deposit->due_at],
            'package_session_used' => $redeemed,
        ];
    }
}
