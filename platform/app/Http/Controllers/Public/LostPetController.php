<?php

namespace App\Http\Controllers\Public;

use App\Domain\Clinical\AnimalChartService;
use App\Domain\Pets\LostPetPhotoService;
use App\Domain\Pets\PublicPetPresenter;
use App\Http\Controllers\Controller;
use App\Models\LostPetReport;
use App\Support\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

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

    /**
     * TB-13: the (re-encoded, metadata free) photo of an ACTIVE report. Same 404 for unknown, closed, expired and photo-less
     * reports and while the feature is off. Short cache, never indexed.
     */
    public function photo(string $publicId, LostPetPhotoService $photos): Response
    {
        abort_unless(LostPetPhotoService::enabled() && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $publicId) === 1, 404);

        $report = $this->active()->where('public_id', $publicId)->first();
        $bytes = $report instanceof LostPetReport ? $photos->read($report) : null;
        abort_if($bytes === null, 404);

        return response($bytes, 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'public, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Content-Disposition' => 'inline; filename="ljubimac.jpg"',
        ]);
    }

    /**
     * E-05: "pronađen ljubimac" po čipu. Čip stiže u TIJELU zahtjeva (nikad u URL-u), a odgovor je isti allow-lista oblik
     * kao u listi i samo za AKTIVNE prijave izgubljenog ljubimca. Čip koji nije u aktivnoj prijavi daje isti 404 kao
     * nepoznat čip: ovo NIJE pretraga registra čipova i ne otkriva da li je životinja registrovana. Nikad vlasnik,
     * koordinate, ID-evi ni čip u odgovoru; kontakt je telefon ambulante (poslovni, javni podatak).
     */
    public function lookupByChip(Request $request): JsonResponse
    {
        $v = $request->validate(['microchip' => ['required', 'string', 'max:30']]);
        $chip = AnimalChartService::normalizeMicrochip((string) $v['microchip']);
        if ($chip === null) {
            return response()->json(['message' => __('registry.public.invalid'), 'errors' => ['microchip' => [__('registry.public.invalid')]]], 422)
                ->withHeaders(['Cache-Control' => 'no-store']);
        }

        $reports = $this->active()->with(['animal.species', 'animal.breed', 'organization'])
            ->whereHas('animal', fn ($q) => $q->withoutGlobalScopes()->where('microchip', $chip)->whereNull('deleted_at'))
            ->orderByDesc('created_at')->limit(5)->get();

        // Audit samo broj pogodaka (bez čipa), organizacija null: javni zahtjev nema tenant kontekst.
        app(AuditLogger::class)->record('lost_pet.chip_lookup', null, ['matched' => $reports->count()], entityType: 'lost_pet_reports');

        abort_if($reports->isEmpty(), 404);

        return response()->json(['data' => $reports->map(fn (LostPetReport $r) => $this->present($r))->values()])
            ->withHeaders(['Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex, nofollow']);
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
            'photo_url' => LostPetPhotoService::enabled() && $r->photo_path !== null ? url('/api/public/lost-pets/'.$r->public_id.'/photo') : null,
        ];
    }
}
