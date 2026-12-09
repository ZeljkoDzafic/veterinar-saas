<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\Species;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DirectoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Organization::with(['directoryListing'])
            ->where('status', 'active')
            ->whereHas('directoryListing', fn ($q) => $q->where('status', 'published'));

        if ($request->filled('species')) {
            $query->whereHas('services', fn ($q) => $q->whereJsonContains('allowed_species', $request->species));
        }

        if ($request->filled('service')) {
            $query->whereHas('services', fn ($q) => $q->where('code', $request->service));
        }

        if ($request->filled('city')) {
            $query->where('city', 'ILIKE', "%{$request->city}%");
        }

        if ($request->filled('country')) {
            $query->where('country_code', $request->country);
        }

        if ($request->filled('lat') && $request->filled('lng') && $request->filled('radius')) {
            $lat = $request->float('lat');
            $lng = $request->float('lng');
            $radius = $request->float('radius', 25);
            $query->selectRaw('*, earth_distance(ll_to_earth(latitude, longitude), ll_to_earth(?, ?)) as distance_km', [$lat, $lng])
                ->whereRaw('earth_distance(ll_to_earth(latitude, longitude), ll_to_earth(?, ?)) <= ?', [$lat, $lng, $radius * 1000])
                ->orderBy('distance_km');
        }

        $practices = $query->paginate($request->integer('per_page', 20));

        return response()->json([
            'data' => $practices->map(fn ($org) => [
                'id' => $org->id,
                'name' => $org->name,
                'slug' => $org->slug,
                'city' => $org->city,
                'country' => $org->country_code,
                'phone' => $org->phone,
                'email' => $org->email,
                'website' => $org->website,
                'latitude' => $org->latitude,
                'longitude' => $org->longitude,
                'emergency_phone' => $org->directoryListing?->emergency_info['phone'] ?? $org->phone,
                'emergency_hours' => $org->directoryListing?->emergency_info['duty_hours'] ?? null,
                'accepts_emergency' => $org->directoryListing?->emergency_info['accepts_emergency'] ?? false,
                'services' => $org->directoryListing?->services_offered ?? [],
                'species_treated' => $org->directoryListing?->species_treated ?? [],
                'rating' => $org->directoryListing?->rating_average ?? 0,
                'review_count' => $org->directoryListing?->rating_count ?? 0,
                'distance_km' => $org->distance_km ?? null,
            ]),
            'meta' => [
                'current_page' => $practices->currentPage(),
                'last_page' => $practices->lastPage(),
                'per_page' => $practices->perPage(),
                'total' => $practices->total(),
            ],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $org = Organization::with(['directoryListing', 'directoryListing.locales', 'services', 'practitioners'])
            ->where('slug', $slug)
            ->where('status', 'active')
            ->whereHas('directoryListing', fn ($q) => $q->where('status', 'published'))
            ->firstOrFail();

        return response()->json([
            'data' => [
                'id' => $org->id,
                'name' => $org->name,
                'slug' => $org->slug,
                'description' => $org->directoryListing?->description ?? $org->description,
                'address' => $org->address,
                'city' => $org->city,
                'country' => $org->country_code,
                'postal_code' => $org->postal_code,
                'phone' => $org->phone,
                'email' => $org->email,
                'website' => $org->website,
                'latitude' => $org->latitude,
                'longitude' => $org->longitude,
                'services' => $org->services->where('is_active', true)->map(fn ($s) => [
                    'code' => $s->code,
                    'name' => $s->name,
                    'type' => $s->type,
                    'duration_minutes' => $s->duration_minutes,
                    'booking_mode' => $s->booking_mode,
                ]),
                'practitioners' => $org->practitioners->where('is_active', true)->map(fn ($p) => [
                    'name' => $p->getFullName(),
                    'title' => $p->title,
                    'specialties' => $p->specialties,
                    'languages' => $p->languages,
                ]),
                'emergency_info' => $org->directoryListing?->emergency_info ?? [
                    'accepts_emergency' => false,
                    'phone' => $org->phone,
                ],
                'payment_methods' => $org->directoryListing?->payment_methods ?? [],
                'insurance_accepted' => $org->directoryListing?->insurance_accepted ?? [],
                'photos' => $org->directoryListing?->photos ?? [],
                'rating' => $org->directoryListing?->rating_average ?? 0,
                'review_count' => $org->directoryListing?->rating_count ?? 0,
            ],
        ]);
    }

    public function services(string $slug): JsonResponse
    {
        $org = Organization::where('slug', $slug)->where('status', 'active')->firstOrFail();

        $services = $org->services()
            ->where('is_active', true)
            ->with('pricing')
            ->get();

        return response()->json([
            'data' => $services->map(fn ($s) => [
                'id' => $s->id,
                'code' => $s->code,
                'name' => $s->name,
                'description' => $s->description,
                'type' => $s->type,
                'booking_mode' => $s->booking_mode,
                'duration_minutes' => $s->duration_minutes,
                'price' => $s->getCurrentPrice()?->base_price ?? null,
                'currency' => $s->getCurrentPrice()?->currency ?? 'BAM',
                'requires_consent' => $s->requires_consent,
                'allowed_species' => $s->allowed_species,
            ]),
        ]);
    }

    public function species(): JsonResponse
    {
        return response()->json([
            'data' => Species::where('is_active', true)->get()->map(fn ($s) => [
                'code' => $s->code,
                'name' => $s->getLocalizedName(),
                'category' => $s->category,
            ]),
        ]);
    }

    public function emergencyNumbers(): JsonResponse
    {
        return response()->json([
            'data' => config('emergency.national_numbers'),
        ]);
    }
}
