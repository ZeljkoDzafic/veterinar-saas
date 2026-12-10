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
            $query->whereHas('directoryListing', fn ($q) => $q->whereJsonContains('emergency_info.accepts_emergency', true)
            );
        }

        $practices = $query->selectRaw('*, earth_distance(ll_to_earth(latitude, longitude), ll_to_earth(?, ?)) as distance_m', [$lat, $lng])
            ->whereRaw('earth_distance(ll_to_earth(latitude, longitude), ll_to_earth(?, ?)) <= ?', [$lat, $lng, $radiusKm * 1000])
            ->orderBy('distance_m')
            ->get();

        return $practices->map(function ($org) {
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
                'has_species_capability' => $species ? $this->checkSpeciesCapability($org->id, $species) : true,
            ];
        })->toArray();
    }

    public function routeEmergencyCase(EmergencyCase $case): void
    {
        $lat = $case->metadata['lat'] ?? null;
        $lng = $case->metadata['lng'] ?? null;
        $species = $case->animal?->species?->code ?? $case->metadata['species'] ?? null;
        $urgency = $case->triage_urgency ?? 'emergency';

        if (! $lat || ! $lng) {
            // Use owner address if available
            if ($case->owner && $case->owner->latitude && $case->owner->longitude) {
                $lat = $case->owner->latitude;
                $lng = $case->owner->longitude;
            }
        }

        if (! $lat || ! $lng) {
            $case->update(['status' => 'triaged']);

            return;
        }

        $radius = config('emergency.routing.initial_radius_km', 25);
        $maxRadius = config('emergency.routing.max_radius_km', 100);
        $step = config('emergency.routing.radius_step_km', 10);

        while ($radius <= $maxRadius) {
            $practices = $this->findNearbyPractices($lat, $lng, $radius, $species, $urgency);

            foreach ($practices as $practice) {
                // Skip if already contacted
                if (EmergencyRoutingLog::where('emergency_case_id', $case->id)
                    ->where('organization_id', $practice['id'])
                    ->exists()) {
                    continue;
                }

                // Log routing attempt
                EmergencyRoutingLog::create([
                    'emergency_case_id' => $case->id,
                    'organization_id' => $practice['id'],
                    'distance_km' => $practice['distance_km'],
                    'estimated_duration_min' => $practice['estimated_duration_min'],
                    'has_species_capability' => $practice['has_species_capability'],
                    'has_emergency_capability' => $practice['accepts_emergency'],
                    'has_duty_shift' => $practice['has_duty_shift'],
                    'result' => 'contacted',
                    'contacted_at' => now(),
                ]);

                // In real implementation, this would trigger notification to practice
                // For now, just mark as contacted
                $case->update([
                    'status' => 'routed',
                    'routed_to_organization_id' => $practice['id'],
                    'routed_at' => now(),
                ]);

                return; // Route to first available practice
            }

            $radius += $step;
        }

        // No practice found within max radius
        $case->update([
            'status' => 'triaged',
            'metadata' => array_merge($case->metadata ?? [], [
                'routing_failed' => true,
                'max_radius_reached' => $maxRadius,
            ]),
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
