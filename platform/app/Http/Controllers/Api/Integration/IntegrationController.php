<?php

namespace App\Http\Controllers\Api\Integration;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Organization;
use App\Support\Tenancy\TenantScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Integracioni API ambulante (read-only, API ključ). Ambulanta se uzima SAMO iz ključa
 * (`api_key_organization_id`), nikad iz zaglavlja ni parametra. Termini ne nose kontakt vlasnika
 * ni klinički sadržaj (razlog posjete, triažu): samo vrijeme, status, uslugu i ID životinje.
 */
class IntegrationController extends Controller
{
    public function practice(Request $request): JsonResponse
    {
        $id = (int) $request->attributes->get('api_key_organization_id');
        $org = Organization::withoutGlobalScopes()->whereKey($id)->firstOrFail();

        return response()->json(['data' => [
            'id' => $org->id,
            'name' => $org->name,
            'city' => $org->city,
            'country_code' => $org->country_code,
            'phone' => $org->phone,
            'email' => $org->email,
        ]]);
    }

    public function appointments(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $id = (int) $request->attributes->get('api_key_organization_id');

        $rows = Appointment::query()->withoutGlobalScope(TenantScope::class)
            ->where('organization_id', $id)
            ->when($validated['from'] ?? null, fn ($q, $from) => $q->where('starts_at', '>=', $from))
            ->when($validated['to'] ?? null, fn ($q, $to) => $q->where('starts_at', '<', Carbon::parse($to)->addDay()))
            ->with('service:id,name')
            ->orderBy('starts_at')
            ->limit(200)
            ->get();

        return response()->json(['data' => $rows->map(fn (Appointment $a) => [
            'id' => $a->id,
            'status' => $a->status,
            'starts_at' => $a->starts_at?->toIso8601String(),
            'ends_at' => $a->ends_at?->toIso8601String(),
            'service' => $a->service?->name,
            'animal_id' => $a->animal_id,
        ])->all()]);
    }
}
