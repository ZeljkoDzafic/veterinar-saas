<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\DirectoryProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * VD-08: javni JSON API imenika veterinarskih ustanova u BiH (za mobilnu aplikaciju). Isti izvor kao
 * HTML imenik (`DirectoryProfile::public()`, RLS propušta samo active/claimed); allow-lista polja,
 * bez koordinata posjetioca i bez internih podataka (zahtjevi za preuzimanje/ispravku, organizacija).
 */
class DirectoryProfileApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'city' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/'],
            'kind' => ['nullable', 'in:'.implode(',', DirectoryProfile::KINDS)],
            'animals' => ['nullable', 'in:pets,livestock'],
            'emergency' => ['nullable', 'boolean'],
            'weekend' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = DirectoryProfile::public();
        if (! empty($f['q'])) {
            $q = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $f['q']);
            $query->where('name', 'ILIKE', "%{$q}%");
        }
        foreach (['city' => 'city_slug', 'kind' => 'kind'] as $param => $column) {
            if (! empty($f[$param])) {
                $query->where($column, $f[$param]);
            }
        }
        if (($f['animals'] ?? null) === 'pets') {
            $query->where('serves_pets', true);
        } elseif (($f['animals'] ?? null) === 'livestock') {
            $query->where('serves_livestock', true);
        }
        if ($request->boolean('emergency')) {
            $query->where('has_emergency', true);
        }
        if ($request->boolean('weekend')) {
            $query->where('open_weekends', true);
        }

        $page = $query->orderByDesc('has_emergency')->orderBy('name')->paginate((int) ($f['per_page'] ?? 24));

        return response()->json([
            'data' => $page->getCollection()->map(fn (DirectoryProfile $p) => $this->present($p))->values(),
            'meta' => ['current_page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total(), 'last_page' => $page->lastPage()],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $profile = DirectoryProfile::public()->where('slug', $slug)->firstOrFail();

        return response()->json(['data' => $this->present($profile)]);
    }

    /** @return array<string, mixed> */
    private function present(DirectoryProfile $p): array
    {
        return [
            'slug' => $p->slug,
            'name' => $p->name,
            'kind' => $p->kind,
            'city' => $p->city,
            'city_slug' => $p->city_slug,
            'canton' => $p->canton,
            'entity' => $p->entity,
            'country_code' => $p->country_code,
            'address' => $p->address,
            'phone' => $p->phone,
            'email' => $p->email,
            'website' => $p->websiteUrl(),
            'working_hours' => $p->working_hours,
            'serves_pets' => $p->serves_pets,
            'serves_livestock' => $p->serves_livestock,
            'has_emergency' => $p->has_emergency,
            'open_weekends' => $p->open_weekends,
            'field_visits' => $p->field_visits,
            'claimed' => $p->isClaimed(),
            'url' => route('directory.show', $p->slug),
        ];
    }
}
