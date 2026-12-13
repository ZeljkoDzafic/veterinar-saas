<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessEmergencyTriage;
use App\Models\EmergencyCase;
use App\Services\EmergencyRoutingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Anonymous emergency intake (A-05, AUDIT S4/S5). Runs under the public.system middleware.
 *
 * Rules enforced here:
 *  - the caller never supplies, and is never linked to, an existing animal or owner record
 *    (a public intake always creates a NEW case with only what the caller typed);
 *  - status is addressed by an unguessable token (only its hash is stored), never the row id;
 *  - coordinates are used in memory for ONE nearest-practice computation and are never stored,
 *    queued or logged (AGENTS rule 6); only practice ids and rounded distances are kept;
 *  - the queue payload is the case id only (no description, no phone, no coordinates).
 */
class EmergencyController extends Controller
{
    public function __construct(protected EmergencyRoutingService $routingService) {}

    public function create(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'description' => 'required|string|max:5000',
            'caller_name' => 'nullable|string|max:255',
            'caller_phone' => 'nullable|string|max:50',
            'species' => 'nullable|string|max:20',
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
        ]);

        $candidates = [];
        if (isset($validated['lat'], $validated['lng'])) {
            $candidates = $this->routingService->candidatesFor(
                (float) $validated['lat'],
                (float) $validated['lng'],
                $validated['species'] ?? null,
            );
        }
        unset($validated['lat'], $validated['lng']);

        $token = Str::random(48);

        $case = EmergencyCase::create([
            'organization_id' => null, // belongs to no organization until routed
            'caller_name' => $validated['caller_name'] ?? null,
            'caller_phone' => $validated['caller_phone'] ?? null,
            'description' => $validated['description'],
            'received_at' => now(),
            'status' => 'received',
            'public_token_hash' => hash('sha256', $token),
            'metadata' => ['species' => $validated['species'] ?? null, 'route_candidates' => $candidates],
        ]);

        ProcessEmergencyTriage::dispatch($case->id);

        return response()->json([
            'data' => [
                'token' => $token, // shown once; required to read the status
                'status' => 'received',
                'message' => 'Vaš poziv je primljen. Trijaža i rutiranje su u toku.',
                'emergency_numbers' => config('emergency.national_numbers'),
            ],
        ], 201);
    }

    public function status(string $token): JsonResponse
    {
        $case = EmergencyCase::withoutGlobalScopes()
            ->with('routedToOrganization')
            ->where('public_token_hash', hash('sha256', $token))
            ->first();

        // Unknown token: same answer as any other nonexistent resource.
        abort_if($case === null, 404);

        return response()->json([
            'data' => [
                'status' => $case->status,
                'triage_urgency' => $case->triage_urgency,
                'routed_to' => $case->routedToOrganization !== null ? [
                    'name' => $case->routedToOrganization->name,
                    'phone' => $case->routedToOrganization->phone,
                ] : null,
                'accepted_at' => $case->accepted_at,
                'arrived_at' => $case->arrived_at,
                'emergency_numbers' => config('emergency.national_numbers'),
            ],
        ]);
    }

    public function nearby(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'radius_km' => 'nullable|numeric|min:1|max:100',
            'species' => 'nullable|string',
            'urgency' => 'nullable|in:emergency,urgent,soon,routine',
        ]);

        $radius = $validated['radius_km'] ?? config('emergency.routing.initial_radius_km', 25);
        $species = $validated['species'] ?? null;
        $urgency = $validated['urgency'] ?? 'emergency';

        $practices = $this->routingService->findNearbyPractices(
            (float) $validated['lat'],
            (float) $validated['lng'],
            (float) $radius,
            $species,
            $urgency
        );

        return response()->json(['data' => $practices]);
    }
}
