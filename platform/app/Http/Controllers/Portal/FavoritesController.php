<?php

namespace App\Http\Controllers\Portal;

use App\Models\Organization;
use App\Models\OwnerFavorite;
use App\Models\Practitioner;
use App\Support\Tenancy\SystemContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Omiljene ambulante i veterinari vlasnika (spec 006, P0-9). Upis ide direktno pod vlasničkim RLS
 * politikama (samo vlastiti redovi, ambulanta vlasnika); SystemContext se koristi samo za provjeru
 * da je ciljna ambulanta javno objavljena i za allow-listu javnih polja u odgovoru. Veterinar se
 * može označiti samo u ambulanti vlasnika (javni direktorijum ne izlaže ID-eve veterinara).
 */
class FavoritesController extends PortalController
{
    public function index(Request $request): JsonResponse
    {
        $owner = $this->owner($request);
        /** @var Collection<int, OwnerFavorite> $rows */
        $rows = OwnerFavorite::query()->where('owner_id', $owner->id)->orderByDesc('id')->limit(200)->get();

        return response()->json(['data' => $this->present($rows)]);
    }

    public function store(Request $request): JsonResponse
    {
        $owner = $this->owner($request);
        $v = $request->validate([
            'practice' => ['required_without:practitioner_id', 'nullable', 'string', 'max:120'],
            'practitioner_id' => ['nullable', 'integer'],
        ]);

        $practitionerId = isset($v['practitioner_id']) ? (int) $v['practitioner_id'] : null;
        if ($practitionerId !== null) {
            $exists = SystemContext::run(fn () => Practitioner::withoutGlobalScopes()->whereKey($practitionerId)
                ->where('organization_id', $owner->organization_id)->where('is_active', true)->exists());
            if (! $exists) {
                return response()->json(['message' => __('mobile.favorites.not_found')], 404);
            }
            $targetId = (int) $owner->organization_id;
        } else {
            $targetId = SystemContext::run(fn () => Organization::query()->where('slug', (string) $v['practice'])
                ->where('status', 'active')->whereHas('directoryListing', fn ($q) => $q->where('status', 'published'))->value('id'));
            if ($targetId === null) {
                return response()->json(['message' => __('mobile.favorites.not_found')], 404);
            }
        }

        $existing = OwnerFavorite::query()->where('owner_id', $owner->id)->where('target_organization_id', $targetId)
            ->when($practitionerId !== null, fn ($q) => $q->where('practitioner_id', $practitionerId), fn ($q) => $q->whereNull('practitioner_id'))->first();

        $created = false;
        if ($existing === null) {
            try {
                $existing = OwnerFavorite::create([
                    'organization_id' => $owner->organization_id, 'owner_id' => $owner->id,
                    'target_organization_id' => $targetId, 'practitioner_id' => $practitionerId,
                ]);
                $created = true;
            } catch (QueryException $e) {
                if ($e->getCode() !== '23505') {
                    throw $e;
                }
                $existing = OwnerFavorite::query()->where('owner_id', $owner->id)->where('target_organization_id', $targetId)
                    ->when($practitionerId !== null, fn ($q) => $q->where('practitioner_id', $practitionerId), fn ($q) => $q->whereNull('practitioner_id'))->firstOrFail();
            }
        }
        $this->audit($owner, 'portal.favorite_added', ['favorite_id' => $existing->id]);

        return response()->json(['data' => $this->present(collect([$existing]))[0]], $created ? 201 : 200);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $owner = $this->owner($request);
        $favorite = OwnerFavorite::query()->where('owner_id', $owner->id)->whereKey($id)->firstOrFail();
        $favorite->delete();
        $this->audit($owner, 'portal.favorite_removed', ['favorite_id' => (int) $id]);

        return response()->json(['message' => __('mobile.favorites.removed')]);
    }

    /**
     * @param  iterable<int, OwnerFavorite>  $rows
     * @return list<array<string, mixed>>
     */
    private function present(iterable $rows): array
    {
        $rows = collect($rows);
        $orgIds = $rows->pluck('target_organization_id')->unique()->values()->all();
        $practIds = $rows->pluck('practitioner_id')->filter()->unique()->values()->all();

        [$orgs, $practitioners] = SystemContext::run(fn () => [
            Organization::query()->whereIn('id', $orgIds)->where('status', 'active')->get(['id', 'name', 'slug', 'city', 'phone'])->keyBy('id'),
            Practitioner::withoutGlobalScopes()->whereIn('id', $practIds)->where('is_active', true)->get()->keyBy('id'),
        ]);

        return $rows->map(function (OwnerFavorite $f) use ($orgs, $practitioners) {
            $org = $orgs->get($f->target_organization_id);
            $p = $f->practitioner_id !== null ? $practitioners->get($f->practitioner_id) : null;

            return [
                'id' => $f->id,
                'type' => $f->practitioner_id === null ? 'practice' : 'practitioner',
                'practice' => $org === null ? null : ['name' => $org->name, 'slug' => $org->slug, 'city' => $org->city, 'phone' => $org->phone],
                'practitioner' => $p === null ? null : ['id' => $p->id, 'name' => $p->getFullName(), 'title' => $p->title],
                'created_at' => $f->created_at,
            ];
        })->values()->all();
    }
}
