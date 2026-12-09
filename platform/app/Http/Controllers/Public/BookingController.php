<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Animal;
use App\Models\Appointment;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\Service;
use App\Services\SchedulingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    protected SchedulingService $schedulingService;

    public function __construct(SchedulingService $schedulingService)
    {
        $this->schedulingService = $schedulingService;
    }

    public function availableSlots(Request $request, string $slug): JsonResponse
    {
        $org = Organization::where('slug', $slug)->where('status', 'active')->firstOrFail();

        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
            'date_from' => 'required|date|after_or_equal:today',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'practitioner_id' => 'nullable|exists:practitioners,id',
            'animal_id' => 'nullable|exists:animals,id',
        ]);

        $service = Service::where('organization_id', $org->id)
            ->where('id', $validated['service_id'])
            ->where('is_active', true)
            ->firstOrFail();

        $dateFrom = $validated['date_from'];
        $dateTo = $validated['date_to'] ?? $dateFrom;
        $practitionerId = $validated['practitioner_id'] ?? null;

        $slots = $this->schedulingService->getAvailableSlots(
            $org->id,
            $service,
            $dateFrom,
            $dateTo,
            $practitionerId
        );

        return response()->json([
            'data' => $slots,
            'meta' => [
                'service' => [
                    'id' => $service->id,
                    'name' => $service->name,
                    'duration_minutes' => $service->duration_minutes,
                    'booking_mode' => $service->booking_mode,
                ],
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    public function create(Request $request, string $slug): JsonResponse
    {
        $org = Organization::where('slug', $slug)->where('status', 'active')->firstOrFail();

        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
            'animal_id' => 'required|exists:animals,id',
            'owner_id' => 'required|exists:owners,id',
            'starts_at' => 'required|date',
            'ends_at' => 'required|date|after:starts_at',
            'practitioner_id' => 'nullable|exists:practitioners,id',
            'room_id' => 'nullable|exists:rooms,id',
            'reason' => 'nullable|string|max:1000',
            'booking_mode' => 'nullable|in:direct,indirect,staff_only',
        ]);

        // Verify animal belongs to owner
        $animal = Animal::where('id', $validated['animal_id'])
            ->where('owner_id', $validated['owner_id'])
            ->where('organization_id', $org->id)
            ->firstOrFail();

        $service = Service::where('organization_id', $org->id)
            ->where('id', $validated['service_id'])
            ->where('is_active', true)
            ->firstOrFail();

        // Check if owner can book this service directly
        $bookingMode = $validated['booking_mode'] ?? $service->booking_mode;
        if ($bookingMode === 'direct' && ! $service->is_emergency) {
            // Allow direct booking
        } elseif ($bookingMode === 'staff_only') {
            return response()->json([
                'message' => 'Ova usluga se može rezervirati samo putem recepcije.',
            ], 403);
        }

        // Check availability
        $conflicts = Appointment::findConflicts(
            $org->id,
            $validated['starts_at'],
            $validated['ends_at'],
            $service->buffer_before_minutes,
            $service->buffer_after_minutes,
            $validated['practitioner_id'] ?? null,
            $validated['room_id'] ?? null
        );

        if ($conflicts->isNotEmpty()) {
            return response()->json([
                'message' => 'Termin nije dostupan. Izaberite drugo vrijeme.',
            ], 409);
        }

        $appointment = Appointment::create([
            'organization_id' => $org->id,
            'animal_id' => $animal->id,
            'owner_id' => $animal->owner_id,
            'service_id' => $service->id,
            'practitioner_id' => $validated['practitioner_id'] ?? null,
            'room_id' => $validated['room_id'] ?? null,
            'status' => $bookingMode === 'direct' ? 'confirmed' : 'requested',
            'booking_mode' => $bookingMode,
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'],
            'duration_minutes' => $service->duration_minutes,
            'buffer_before_minutes' => $service->buffer_before_minutes,
            'buffer_after_minutes' => $service->buffer_after_minutes,
            'reason' => $validated['reason'],
            'created_by' => auth()->id(),
        ]);

        if ($bookingMode === 'direct') {
            $appointment->confirm(auth()->user());
        }

        return response()->json([
            'data' => [
                'id' => $appointment->id,
                'status' => $appointment->status,
                'starts_at' => $appointment->starts_at,
                'ends_at' => $appointment->ends_at,
                'service' => $service->name,
                'practitioner' => $appointment->practitioner?->getFullName(),
                'room' => $appointment->room?->name,
            ],
        ], 201);
    }

    public function myAppointments(Request $request): JsonResponse
    {
        $owner = $request->user('portal')->owner;
        if (! $owner) {
            return response()->json(['message' => 'Nema povezanog vlasničkog profila'], 404);
        }

        $query = Appointment::with(['service', 'practitioner', 'room', 'animal'])
            ->where('owner_id', $owner->id)
            ->where('organization_id', app('tenant')->id);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('from')) {
            $query->where('starts_at', '>=', $request->date('from'));
        }

        if ($request->filled('to')) {
            $query->where('starts_at', '<=', $request->date('to'));
        }

        $appointments = $query->orderBy('starts_at', 'desc')
            ->paginate($request->integer('per_page', 20));

        return response()->json([
            'data' => $appointments->map(fn ($a) => [
                'id' => $a->id,
                'status' => $a->status,
                'starts_at' => $a->starts_at,
                'ends_at' => $a->ends_at,
                'service' => $a->service->name,
                'animal' => $a->animal->name,
                'practitioner' => $a->practitioner?->getFullName(),
                'room' => $a->room?->name,
            ]),
            'meta' => [
                'current_page' => $appointments->currentPage(),
                'last_page' => $appointments->lastPage(),
                'total' => $appointments->total(),
            ],
        ]);
    }
}
