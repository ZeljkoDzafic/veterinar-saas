<?php

namespace App\Http\Controllers\Public;

use App\Domain\Notifications\StaffRequestNotifier;
use App\Domain\Scheduling\BookingLimits;
use App\Domain\Scheduling\WaitlistService;
use App\Http\Controllers\Controller;
use App\Models\Animal;
use App\Models\Appointment;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\Service;
use App\Models\Species;
use App\Services\SchedulingService;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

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

    /**
     * Anonymous online booking REQUEST (A-11, AUDIT N5). The caller is nobody the practice knows,
     * so the endpoint never accepts an `animal_id` or `owner_id` (that would let anyone book, read
     * names for or attach visits to an existing client's animal) and never attaches the request to
     * an existing owner record found by phone/e-mail. It always creates a NEW, unverified owner and
     * animal record from what the caller typed and a `requested` appointment that staff confirm
     * (Constitution §5: nothing is confirmed without reserved resources); duplicates are merged by
     * the practice. Existing clients book through the authenticated portal, where the animal is
     * verified by the owner-scoped RLS context. Emergency and staff-only services are refused
     * (phone first, rule 8).
     */
    public function create(Request $request, string $slug): JsonResponse
    {
        $org = app(TenantContext::class)->getTenant();
        abort_if($org === null, 404);

        $validated = $request->validate([
            'service_id' => 'required|integer|exists:services,id',
            'starts_at' => 'required|date|after:now',
            'practitioner_id' => 'nullable|integer|exists:practitioners,id',
            'reason' => 'nullable|string|max:1000',
            'owner' => 'required|array',
            'owner.first_name' => 'required|string|max:100',
            'owner.last_name' => 'required|string|max:100',
            'owner.phone' => 'required|string|min:6|max:50',
            'owner.email' => 'nullable|email|max:255',
            'animal' => 'required|array',
            'animal.name' => 'required|string|max:100',
            'animal.species_code' => 'required|string|max:30|exists:species,code',
            'animal.sex' => 'nullable|in:male,female,unknown',
        ]);

        $service = Service::where('organization_id', $org->id)
            ->where('id', $validated['service_id'])
            ->where('is_active', true)
            ->firstOrFail();

        if ($service->is_emergency || $service->booking_mode !== 'direct' && $service->booking_mode !== 'indirect') {
            return response()->json([
                'message' => 'Ova usluga se ne može rezervirati putem interneta. Pozovite ambulantu.',
                'phone' => $org->phone,
                'emergency_numbers' => config('emergency.national_numbers'),
            ], 422);
        }

        $speciesCode = (string) $validated['animal']['species_code'];
        if (! $service->isAllowedForSpecies($speciesCode)) {
            return response()->json(['message' => 'Usluga nije dostupna za odabranu vrstu životinje.'], 422);
        }

        // Abuse brake per phone number (the IP throttle is on the route).
        $phone = preg_replace('/[\s\-()]/', '', (string) $validated['owner']['phone']) ?? '';
        $limiterKey = 'public_booking:'.$org->id.':'.hash('sha256', $phone);
        if (RateLimiter::tooManyAttempts($limiterKey, 3)) {
            return response()->json(['message' => 'Previše zahtjeva. Pozovite ambulantu.'], 429);
        }
        RateLimiter::hit($limiterKey, 3600);

        $startsAt = Carbon::parse($validated['starts_at']);
        $limit = app(BookingLimits::class)->violation($org, $startsAt, $phone);
        if ($limit !== null) {
            return response()->json(['message' => $limit, 'phone' => $org->phone], 422);
        }
        $endsAt = $startsAt->copy()->addMinutes($service->duration_minutes);

        $conflicts = Appointment::findConflicts(
            (string) $org->id,
            $startsAt,
            $endsAt,
            $service->buffer_before_minutes,
            $service->buffer_after_minutes,
            isset($validated['practitioner_id']) ? (string) $validated['practitioner_id'] : null,
        );
        if ($conflicts->isNotEmpty()) {
            return response()->json(['message' => 'Termin nije dostupan. Izaberite drugo vrijeme.'], 409);
        }

        $appointment = DB::transaction(function () use ($org, $validated, $service, $speciesCode, $startsAt, $endsAt) {
            $owner = Owner::create([
                'organization_id' => $org->id,
                'first_name' => $validated['owner']['first_name'],
                'last_name' => $validated['owner']['last_name'],
                'phone' => $validated['owner']['phone'],
                'email' => $validated['owner']['email'] ?? null,
                'is_active' => true,
                'marketing_opt_in' => false,
                'preferences' => ['source' => 'public_booking', 'unverified' => true],
            ]);

            $animal = Animal::create([
                'organization_id' => $org->id,
                'owner_id' => $owner->id,
                'species_id' => Species::where('code', $speciesCode)->value('id'),
                'name' => $validated['animal']['name'],
                'sex' => $validated['animal']['sex'] ?? 'unknown',
                'status' => 'active',
            ]);

            return Appointment::create([
                'organization_id' => $org->id,
                'animal_id' => $animal->id,
                'owner_id' => $owner->id,
                'service_id' => $service->id,
                'practitioner_id' => $validated['practitioner_id'] ?? null,
                'status' => 'requested',
                'booking_mode' => 'indirect',
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'duration_minutes' => $service->duration_minutes,
                'buffer_before_minutes' => $service->buffer_before_minutes,
                'buffer_after_minutes' => $service->buffer_after_minutes,
                'reason' => $validated['reason'] ?? null,
                'metadata' => ['source' => 'public_booking'],
            ]);
        });

        app(StaffRequestNotifier::class)->appointmentRequested($appointment, 'public');
        app(AuditLogger::class)->record('public_booking.requested', $appointment, ['source' => 'public'], organizationId: $org->id);

        return response()->json([
            'data' => [
                'status' => 'requested',
                'starts_at' => $appointment->starts_at,
                'ends_at' => $appointment->ends_at,
                'service' => $service->name,
                'message' => 'Zahtjev je primljen. Ambulanta će potvrditi termin.',
            ],
        ], 201);
    }

    /** D-03: join the waiting list (no free slot). Same trust rules as the anonymous booking request. */
    public function joinWaitlist(Request $request, string $slug): JsonResponse
    {
        $org = app(TenantContext::class)->getTenant();
        abort_if($org === null, 404);

        $v = $request->validate([
            'service_id' => 'required|integer|exists:services,id',
            'date_from' => 'required|date|after_or_equal:today',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'urgency' => 'nullable|in:routine,soon',
            'owner.first_name' => 'required|string|max:100',
            'owner.last_name' => 'required|string|max:100',
            'owner.phone' => 'required|string|min:6|max:50',
            'owner.email' => 'nullable|email|max:255',
            'owner.sms' => 'nullable|boolean',
            'animal.name' => 'required|string|max:100',
            'animal.species_code' => 'required|string|max:30|exists:species,code',
        ]);
        $service = Service::where('organization_id', $org->id)->where('id', $v['service_id'])->where('is_active', true)->firstOrFail();
        if ($service->is_emergency) {
            return response()->json(['message' => 'Hitni slučajevi ne idu na listu čekanja. Pozovite ambulantu.', 'phone' => $org->phone], 422);
        }

        $phone = preg_replace('/[\s\-()]/', '', (string) $v['owner']['phone']) ?? '';
        $key = 'public_waitlist:'.$org->id.':'.hash('sha256', $phone);
        if (RateLimiter::tooManyAttempts($key, 2)) {
            return response()->json(['message' => 'Previše zahtjeva. Pozovite ambulantu.'], 429);
        }
        RateLimiter::hit($key, 3600);

        try {
            app(WaitlistService::class)->join(
                $org, $service, $v['owner'], $v['animal'], Carbon::parse($v['date_from']),
                isset($v['date_to']) ? Carbon::parse($v['date_to']) : null, $v['urgency'] ?? 'routine',
            );
        } catch (\DomainException) {
            return response()->json(['message' => 'Lista čekanja je trenutno puna. Pozovite ambulantu.', 'phone' => $org->phone], 422);
        }

        return response()->json(['data' => ['status' => 'waiting', 'message' => 'Upisani ste na listu čekanja. Javit ćemo se kad se termin oslobodi.']], 201);
    }

    public function myAppointments(Request $request): JsonResponse
    {
        $owner = $request->user('portal');
        // The token is bound to ONE practice (org claim, A-15): another practice's slug is a 404.
        abort_unless($owner instanceof Owner && (string) $owner->organization_id === (string) app(TenantContext::class)->getTenantId(), 404);

        $query = Appointment::with(['service', 'practitioner', 'animal'])
            ->where('owner_id', $owner->id);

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
            ]),
            'meta' => [
                'current_page' => $appointments->currentPage(),
                'last_page' => $appointments->lastPage(),
                'total' => $appointments->total(),
            ],
        ]);
    }
}
