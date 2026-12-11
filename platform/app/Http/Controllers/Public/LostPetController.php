<?php

namespace App\Http\Controllers\Public;

use App\Domain\Pets\PublicPetPresenter;
use App\Http\Controllers\Controller;
use App\Models\LostPetReport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Javna lista izgubljenih ljubimaca (spec 006). Radi u sistemskom kontekstu (middleware
 * `public.system`) pa odgovara ISKLJUČIVO allow-listom iz PublicPetPresenter + polja prijave:
 * bez vlasnika, bez koordinata, bez ID-eva ambulante/životinje. Kontakt je telefon ambulante.
 */
class LostPetController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $v = $request->validate([
            'species' => ['nullable', 'string', 'max:20'],
            'area' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = $this->active()->with(['animal.species', 'animal.breed', 'organization']);
        if (! empty($v['species'])) {
            $query->whereHas('animal.species', fn ($q) => $q->where('code', $v['species']));
        }
        if (! empty($v['area'])) {
            $area = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], (string) $v['area']);
            $query->where('last_seen_area', 'ILIKE', "%{$area}%");
        }

        $page = $query->orderByDesc('created_at')->paginate((int) ($v['per_page'] ?? 20));

        return response()->json([
            'data' => $page->map(fn (LostPetReport $r) => $this->present($r))->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }

    public function show(string $publicId): JsonResponse
    {
        abort_unless(preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $publicId) === 1, 404);

        $report = $this->active()->with(['animal.species', 'animal.breed', 'organization'])->where('public_id', $publicId)->firstOrFail();

        return response()->json(['data' => $this->present($report)]);
    }

    /** @return Builder<LostPetReport> */
    private function active(): Builder
    {
        return LostPetReport::withoutGlobalScopes()->where('status', 'active')
            ->where('created_at', '>=', now()->subDays((int) config('portal.lost_pets.public_days', 60)));
    }

    /** @return array<string, mixed> */
    private function present(LostPetReport $r): array
    {
        return [
            'id' => $r->public_id,
            'status' => $r->status,
            'pet' => $r->animal === null ? null : PublicPetPresenter::pet($r->animal, $r->show_animal_name),
            'last_seen_area' => $r->last_seen_area,
            'last_seen_at' => $r->last_seen_at,
            'description' => $r->description,
            'reported_at' => $r->created_at,
            'contact' => PublicPetPresenter::practice($r->organization),
        ];
    }
}
