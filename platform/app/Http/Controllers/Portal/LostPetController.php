<?php

namespace App\Http\Controllers\Portal;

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
    public function __construct(private readonly PiiRedactor $redactor) {}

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
        $this->audit($owner, 'portal.lost_pet_resolved', ['report_id' => $report->id, 'status' => $report->status]);

        return response()->json(['data' => $this->summary($report->load('animal'))]);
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
            'created_at' => $r->created_at,
            'resolved_at' => $r->resolved_at,
        ];
    }
}
