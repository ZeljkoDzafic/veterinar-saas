<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Pets\LostPetPhotoException;
use App\Domain\Pets\LostPetPhotoService;
use App\Models\Animal;
use App\Models\LostPetReport;
use App\Support\Privacy\PiiRedactor;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Prijava izgubljenog ljubimca (spec 006, P0-9). Vlasnik prijavljuje SAMO svog ljubimca (RLS WITH
 * CHECK to garantuje i na nivou baze), opis i područje su slobodan tekst iz kojeg se pri upisu
 * uklanjaju telefon/e-mail/duge šifre, a koordinate se ne primaju uopšte (ADR-0009, Ustav §6).
 */
class LostPetController extends PortalController
{
    public function __construct(private readonly PiiRedactor $redactor, private readonly LostPetPhotoService $photos) {}

    public function index(Request $request): JsonResponse
    {
        $owner = $this->owner($request);
        /** @var Collection<int, LostPetReport> $rows */
        $rows = LostPetReport::query()->with('animal')->where('owner_id', $owner->id)->orderByDesc('id')->limit(100)->get();

        return response()->json(['data' => $rows->map(fn (LostPetReport $r) => $this->summary($r))->values()]);
    }

    public function store(Request $request): JsonResponse
    {
        $owner = $this->owner($request);
        $v = $request->validate([
            'animal_id' => ['required', 'integer'],
            'last_seen_area' => ['nullable', 'string', 'max:160'],
            'last_seen_at' => ['nullable', 'date', 'before_or_equal:now'],
            'description' => ['nullable', 'string', 'max:1000'],
            'show_animal_name' => ['nullable', 'boolean'],
        ]);

        $animal = Animal::query()->whereKey((int) $v['animal_id'])->first(); // vlasnički RLS: samo vlastiti ljubimci
        if ($animal === null) {
            return response()->json(['message' => __('mobile.lost.animal_not_found')], 404);
        }
        if (LostPetReport::query()->where('animal_id', $animal->id)->where('status', 'active')->exists()) {
            return response()->json(['message' => __('mobile.lost.already_active')], 409);
        }

        $report = LostPetReport::create([
            'organization_id' => $owner->organization_id,
            'owner_id' => $owner->id,
            'animal_id' => $animal->id,
            'public_id' => (string) Str::uuid(),
            'status' => 'active',
            'last_seen_area' => $this->clean($v['last_seen_area'] ?? null),
            'last_seen_at' => $v['last_seen_at'] ?? null,
            'description' => $this->clean($v['description'] ?? null),
            'show_animal_name' => (bool) ($v['show_animal_name'] ?? false),
        ]);
        $this->audit($owner, 'portal.lost_pet_reported', ['report_id' => $report->id]);

        return response()->json(['data' => $this->summary($report->load('animal'))], 201);
    }

    public function resolve(Request $request, string $id): JsonResponse
    {
        $owner = $this->owner($request);
        $v = $request->validate(['status' => ['required', 'in:found,closed']]);

        $report = LostPetReport::query()->where('owner_id', $owner->id)->whereKey($id)->firstOrFail();
        if ($report->status !== 'active') {
            return response()->json(['message' => __('mobile.lost.not_active')], 422);
        }
        $report->update(['status' => $v['status'], 'resolved_at' => now()]);
        $this->photos->remove($report); // the photo is public only while the report is active
        $this->audit($owner, 'portal.lost_pet_resolved', ['report_id' => $report->id, 'status' => $report->status]);

        return response()->json(['data' => $this->summary($report->load('animal'))]);
    }

    /** TB-13: photo upload (multipart `photo`); stored re-encoded, EXIF dropped. 404 while the feature is off. */
    public function photo(Request $request, string $id): JsonResponse
    {
        abort_unless(LostPetPhotoService::enabled(), 404);
        $owner = $this->owner($request);
        $request->validate(['photo' => ['required', 'file', 'max:'.(int) ceil((int) config('portal.lost_pets.photo_max_bytes', 4 * 1024 * 1024) / 1024)]]);

        $report = LostPetReport::query()->where('owner_id', $owner->id)->whereKey($id)->firstOrFail();
        try {
            $this->photos->store($report, $request->file('photo'));
        } catch (LostPetPhotoException $e) {
            return response()->json(['message' => __('lost_pets.photo.'.$e->getMessage())], 422);
        }
        $this->audit($owner, 'portal.lost_pet_photo_set', ['report_id' => $report->id]);

        return response()->json(['data' => $this->summary($report->refresh()->load('animal'))]);
    }

    public function removePhoto(Request $request, string $id): JsonResponse
    {
        abort_unless(LostPetPhotoService::enabled(), 404);
        $owner = $this->owner($request);
        $report = LostPetReport::query()->where('owner_id', $owner->id)->whereKey($id)->firstOrFail();
        $this->photos->remove($report);
        $this->audit($owner, 'portal.lost_pet_photo_removed', ['report_id' => $report->id]);

        return response()->json(['data' => $this->summary($report->refresh()->load('animal'))]);
    }

    private function clean(?string $text): ?string
    {
        $text = $text === null ? null : trim($text);

        return $text === null || $text === '' ? null : $this->redactor->redact($text)['text'];
    }

    /** @return array<string, mixed> vlasnik vidi svoju prijavu; isti oblik kao javni + status */
    private function summary(LostPetReport $r): array
    {
        return [
            'id' => $r->id,
            'public_id' => $r->public_id,
            'status' => $r->status,
            'animal' => ['id' => $r->animal_id, 'name' => $r->animal?->name],
            'last_seen_area' => $r->last_seen_area,
            'last_seen_at' => $r->last_seen_at,
            'description' => $r->description,
            'show_animal_name' => $r->show_animal_name,
            'has_photo' => LostPetPhotoService::enabled() && $r->photo_path !== null,
            'created_at' => $r->created_at,
            'resolved_at' => $r->resolved_at,
        ];
    }
}
