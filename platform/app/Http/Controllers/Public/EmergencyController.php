<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessEmergencyTriage;
use App\Models\EmergencyCase;
use App\Services\EmergencyRoutingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmergencyController extends Controller
{
    protected EmergencyRoutingService $routingService;

    public function __construct(EmergencyRoutingService $routingService)
    {
        $this->routingService = $routingService;
    }

    public function create(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'description' => 'required|string|max:5000',
            'caller_name' => 'nullable|string|max:255',
            'caller_phone' => 'nullable|string|max:50',
            'animal_id' => 'nullable|exists:animals,id',
            'owner_id' => 'nullable|exists:owners,id',
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
        ]);

        $case = EmergencyCase::create([
            'organization_id' => null, // will be set after routing
            'animal_id' => $validated['animal_id'] ?? null,
            'owner_id' => $validated['owner_id'] ?? null,
            'caller_name' => $validated['caller_name'],
            'caller_phone' => $validated['caller_phone'],
            'description' => $validated['description'],
            'received_at' => now(),
            'status' => 'received',
        ]);

        // Trigger async triage and routing
        ProcessEmergencyTriage::dispatch($case->id, $validated);

        return response()->json([
            'data' => [
                'id' => $case->id,
                'status' => 'received',
                'message' => 'Vaš poziv je primljen. Trijaža i rutiranje su u toku.',
                'emergency_numbers' => config('emergency.national_numbers'),
            ],
        ], 201);
    }

    public function status(string $id): JsonResponse
    {
        $case = EmergencyCase::with(['routedToOrganization', 'routedToPractitioner', 'acceptor'])
            ->findOrFail($id);

        return response()->json([
            'data' => [
                'id' => $case->id,
                'status' => $case->status,
                'triage_urgency' => $case->triage_urgency,
                'triage_result' => $case->triage_result,
                'routed_to' => $case->routedToOrganization?->name,
                'routed_to_practitioner' => $case->routedToPractitioner?->getFullName(),
                'accepted_by' => $case->acceptor?->getFullName(),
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
            $validated['lat'],
            $validated['lng'],
            $radius,
            $species,
            $urgency
        );

        return response()->json([
            'data' => $practices,
        ]);
    }
}
