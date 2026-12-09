<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Consent;
use App\Models\DataSharingRequest;
use App\Models\Owner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConsentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $owner = $request->user('portal')->owner;

        $consents = Consent::with(['animal', 'granter'])
            ->where('owner_id', $owner->id)
            ->orderBy('granted_at', 'desc')
            ->get();

        return response()->json([
            'data' => $consents->map(fn ($c) => [
                'id' => $c->id,
                'animal' => $c->animal?->name,
                'purpose' => $c->purpose,
                'status' => $c->status,
                'scope' => $c->scope,
                'granted_to' => $c->granted_to,
                'granted_at' => $c->granted_at,
                'expires_at' => $c->expires_at,
                'revoked_at' => $c->revoked_at,
                'is_active' => $c->isActive(),
            ]),
        ]);
    }

    public function grant(Request $request): JsonResponse
    {
        $owner = $request->user('portal')->owner;

        $validated = $request->validate([
            'animal_id' => 'nullable|exists:animals,id',
            'purpose' => 'required|in:clinical_record,vaccinations,medications,lab_results,billing,marketing',
            'scope' => 'nullable|array',
            'granted_to' => 'nullable|array',
            'expires_at' => 'nullable|date|after:now',
        ]);

        // Verify animal belongs to owner if provided
        if ($validated['animal_id']) {
            $owner->animals()->findOrFail($validated['animal_id']);
        }

        $consent = Consent::create([
            'organization_id' => app('tenant')->id,
            'owner_id' => $owner->id,
            'animal_id' => $validated['animal_id'] ?? null,
            'purpose' => $validated['purpose'],
            'scope' => $validated['scope'] ?? null,
            'granted_to' => $validated['granted_to'] ?? null,
            'granted_at' => now(),
            'expires_at' => $validated['expires_at'] ?? null,
            'granted_by' => auth()->id(),
            'signature_hash' => hash('sha256', $owner->id.$validated['purpose'].now()->toIso8601String()),
        ]);

        return response()->json([
            'data' => $consent,
        ], 201);
    }

    public function revoke(Request $request, string $id): JsonResponse
    {
        $owner = $request->user('portal')->owner;

        $consent = Consent::where('owner_id', $owner->id)
            ->where('id', $id)
            ->firstOrFail();

        $validated = $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        $consent->revoke($owner->user, $validated['reason']);

        return response()->json([
            'message' => 'Pristanak je povučen',
        ]);
    }

    public function dataSharingRequests(Request $request): JsonResponse
    {
        $owner = $request->user('portal')->owner;

        $requests = DataSharingRequest::with(['organization', 'targetOrganization', 'animal'])
            ->where('owner_id', $owner->id)
            ->orderBy('requested_at', 'desc')
            ->get();

        return response()->json([
            'data' => $requests->map(fn ($r) => [
                'id' => $r->id,
                'from_organization' => $r->organization->name,
                'to_organization' => $r->targetOrganization->name,
                'animal' => $r->animal?->name,
                'requested_purposes' => $r->requested_purposes,
                'status' => $r->status,
                'requested_at' => $r->requested_at,
                'responded_at' => $r->responded_at,
                'access_granted_at' => $r->access_granted_at,
            ]),
        ]);
    }
}
