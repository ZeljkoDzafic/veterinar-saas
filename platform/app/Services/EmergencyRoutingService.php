<?php

namespace App\Services;

use App\Models\EmergencyCase;
use App\Models\EmergencyDutyShift;
use App\Models\EmergencyRoutingLog;
use App\Models\Organization;
use App\Models\Service;
use Carbon\Carbon;

class EmergencyRoutingService
{
    public function findNearbyPractices(
        float $lat,
        float $lng,
        float $radiusKm = 25,
        ?string $species = null,
        string $urgency = 'emergency'
    ): array {
        $query = Organization::with(['directoryListing'])
            ->where('status', 'active')
            ->whereHas('directoryListing', fn ($q) => $q->where('status', 'published'));

        if ($species) {
            $query->whereHas('services', fn ($q) => $q->whereJsonContains('allowed_species', $species));
        }

        if ($urgency === 'emergency' || $urgency === 'urgent') {
            $query->whereHas('directoryListing', fn ($q) => $q->whereJsonContains('emergency_info', ['accepts_emergency' => true])
            );
        }

        $practices = $query->selectRaw('*, earth_distance(ll_to_earth(latitude, longitude), ll_to_earth(?, ?)) as distance_m', [$lat, $lng])
            ->whereRaw('earth_distance(ll_to_earth(latitude, longitude), ll_to_earth(?, ?)) <= ?', [$lat, $lng, $radiusKm * 1000])
            ->orderBy('distance_m')
            ->get();

        return $practices->map(function ($org) use ($species) {
            $distanceKm = round($org->distance_m / 1000, 1);
            $hasDutyShift = $this->hasActiveDutyShift($org->id);

            return [
                'id' => $org->id,
                'name' => $org->name,
                'slug' => $org->slug,
                'address' => $org->address,
                'city' => $org->city,
                'phone' => $org->phone,
                'emergency_phone' => $org->directoryListing?->emergency_info['phone'] ?? $org->phone,
                'emergency_hours' => $org->directoryListing?->emergency_info['duty_hours'] ?? null,
                'distance_km' => $distanceKm,
                'estimated_duration_min' => $this->estimateDuration($distanceKm),
                'accepts_emergency' => $org->directoryListing?->emergency_info['accepts_emergency'] ?? false,
                'has_duty_shift' => $hasDutyShift,
                'has_species_capability' => ($species !== null && $species !== '') ? $this->checkSpeciesCapability($org->id, $species) : true,
            ];
        })->toArray();
    }

    /**
     * Nearest practices for a caller position, computed ONCE at intake from coordinates that live
     * only in this call. Returns practice ids with distance rounded to whole km; the coordinates
     * themselves are never stored (rule 6). Capped, ordered by distance.
     *
     * @return list<array{organization_id: int, distance_km: int}>
     */
    public function candidatesFor(float $lat, float $lng, ?string $species = null, int $limit = 10): array
    {
        $maxRadius = (float) config('emergency.routing.max_radius_km', 100);
        $practices = $this->findNearbyPractices($lat, $lng, $maxRadius, $species, 'emergency');

        return array_values(array_map(
            fn (array $p) => ['organization_id' => (int) $p['id'], 'distance_km' => (int) round($p['distance_km'])],
            array_slice($practices, 0, $limit),
        ));
    }

    /**
     * Route a triaged case to the first stored candidate that has not been contacted yet.
     * Works from candidate practice ids only; there are no coordinates to read here.
     */
    public function routeEmergencyCase(EmergencyCase $case): void
    {
        $candidates = $case->metadata['route_candidates'] ?? [];

        if ($candidates === []) {
            $case->update(['status' => 'triaged']);

            return;
        }

        foreach ($candidates as $candidate) {
            $organizationId = (int) $candidate['organization_id'];

            if (EmergencyRoutingLog::where('emergency_case_id', $case->id)
                ->where('organization_id', $organizationId)
                ->exists()) {
                continue;
            }

            $species = $case->metadata['species'] ?? null;
            $distanceKm = (float) $candidate['distance_km'];

            EmergencyRoutingLog::create([
                'emergency_case_id' => $case->id,
                'organization_id' => $organizationId,
                'distance_km' => $distanceKm,
                'estimated_duration_min' => $this->estimateDuration($distanceKm),
                'has_species_capability' => ($species !== null && $species !== '') ? $this->checkSpeciesCapability((string) $organizationId, $species) : true,
                'has_emergency_capability' => true,
                'has_duty_shift' => $this->hasActiveDutyShift((string) $organizationId),
                'result' => 'contacted',
                'contacted_at' => now(),
            ]);

            // Notification to the practice is a separate, tracked task; here the case is marked routed.
            $case->update([
                'status' => 'routed',
                'routed_to_organization_id' => $organizationId,
                'routed_at' => now(),
            ]);

            return;
        }

        $case->update([
            'status' => 'triaged',
            'metadata' => array_merge($case->metadata ?? [], ['routing_failed' => true]),
        ]);
    }

    public function acceptEmergencyCase(EmergencyCase $case, string $organizationId, string $userId): void
    {
        $log = EmergencyRoutingLog::where('emergency_case_id', $case->id)
            ->where('organization_id', $organizationId)
            ->latest('contacted_at')
            ->first();

        if ($log) {
            $log->update([
                'result' => 'accepted',
                'responded_at' => now(),
            ]);
        }

        $case->update([
            'status' => 'accepted',
            'routed_to_organization_id' => $organizationId,
            'accepted_by' => $userId,
            'accepted_at' => now(),
        ]);
    }

    protected function hasActiveDutyShift(string $organizationId): bool
    {
        $now = now();

        return EmergencyDutyShift::where('organization_id', $organizationId)
            ->whereIn('date', [$now->toDateString(), $now->copy()->subDay()->toDateString()])
            ->get()
            ->contains(function (EmergencyDutyShift $shift) use ($now): bool {
                $shiftDate = $shift->date->toDateString();
                $startsAt = Carbon::parse($shiftDate.' '.$shift->start_time->format('H:i:s'));
                $endsAt = Carbon::parse($shiftDate.' '.$shift->end_time->format('H:i:s'));

                if ($endsAt <= $startsAt) {
                    $endsAt->addDay();
                }

                return $now->betweenIncluded($startsAt, $endsAt);
            });
    }

    protected function checkSpeciesCapability(string $organizationId, string $species): bool
    {
        return Service::where('organization_id', $organizationId)
            ->where('is_active', true)
            ->whereJsonContains('allowed_species', $species)
            ->exists();
    }

    protected function estimateDuration(float $distanceKm): int
    {
        // Rough estimate: 1 min per km in urban, 0.5 min per km on highway
        // Average ~40 km/h effective speed
        return max(5, (int) ceil($distanceKm / 40 * 60));
    }
}
