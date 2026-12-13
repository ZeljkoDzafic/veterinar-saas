<?php

namespace App\Http\Controllers\Portal;

use App\Models\Animal;
use App\Models\ClinicalRecord;
use App\Models\Encounter;
use App\Models\LabResult;
use App\Models\Medication;
use App\Models\Vaccination;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Read-only view of the owner's OWN data. There is no owner/organization filtering in these
 * queries on purpose as the only guard: the database context (owner-scoped RLS, migration 0031)
 * makes any other row invisible even if a query forgot a condition; the conditions below are the
 * second layer and the response shape is an explicit allow-list.
 *
 * An owner's right to see their own data does not depend on a consent record; `consents` here
 * govern what OTHER practices may read (see ConsentController).
 */
class RecordsController extends PortalController
{
    private const LIMIT = 200;

    public function animals(Request $request): JsonResponse
    {
        $this->owner($request);

        /** @var Collection<int, Animal> $animals */
        $animals = Animal::query()->where('status', 'active')->with(['species', 'breed', 'ownerProfile'])
            ->orderBy('name')->limit(self::LIMIT)->get();

        return response()->json(['data' => $animals->map(fn (Animal $a) => $this->animalSummary($a) + $this->ownerPart($a))->values()]);
    }

    public function animal(Request $request, string $animalId): JsonResponse
    {
        $this->owner($request);
        $animal = Animal::query()->with(['species', 'breed', 'ownerProfile', 'allergies' => fn ($q) => $q->whereNull('resolved_at'), 'weights'])->findOrFail($animalId);

        return response()->json(['data' => $this->animalSummary($animal) + $this->ownerPart($animal) + [
            'allergies' => $animal->allergies->map(fn ($a) => ['allergen' => $a->allergen, 'reaction' => $a->reaction, 'severity' => $a->severity])->values(),
            'weights' => $animal->weights->sortBy('measured_at')->map(fn ($w) => ['measured_at' => $w->measured_at?->toDateString(), 'weight_kg' => $w->weight_kg])->values(),
        ]]);
    }

    public function animalRecords(Request $request, string $animalId): JsonResponse
    {
        $owner = $this->owner($request);
        $animal = Animal::query()->with(['species', 'breed'])->findOrFail($animalId);

        /** @var Collection<int, Encounter> $encounters */
        $encounters = Encounter::query()
            ->with(['clinicalRecords' => fn ($q) => $q->where('status', 'signed'), 'practitioner'])
            ->where('animal_id', $animal->id)
            ->orderByDesc('started_at')->limit(self::LIMIT)->get();

        $this->audit($owner, 'portal.records_read', ['animal_id' => $animal->id, 'count' => $encounters->count()]);

        return response()->json([
            'data' => [
                'animal' => $this->animalSummary($animal),
                'encounters' => $encounters->map(fn (Encounter $e) => [
                    'id' => $e->id,
                    'type' => $e->type,
                    'status' => $e->status,
                    'started_at' => $e->started_at,
                    'ended_at' => $e->ended_at,
                    'practitioner' => $e->practitioner?->getFullName(),
                    'records' => $e->clinicalRecords->map(fn (ClinicalRecord $r) => [
                        'id' => $r->id,
                        'type' => $r->record_type,
                        'signed_at' => $r->signed_at,
                    ])->values(),
                ])->values(),
            ],
        ]);
    }

    public function clinicalRecord(Request $request, string $recordId): JsonResponse
    {
        $owner = $this->owner($request);

        // RLS only lets a SIGNED record of the owner's own animal through; an unknown, unsigned or
        // foreign id is the same 404.
        $record = ClinicalRecord::query()->with(['encounter', 'animal'])
            ->where('status', 'signed')->findOrFail($recordId);

        $this->audit($owner, 'portal.record_read', ['record_id' => $record->id, 'animal_id' => $record->animal_id]);

        return response()->json([
            'data' => [
                'id' => $record->id,
                'type' => $record->record_type,
                'encounter' => $record->encounter !== null ? [
                    'id' => $record->encounter->id,
                    'type' => $record->encounter->type,
                    'started_at' => $record->encounter->started_at,
                ] : null,
                'animal' => ['id' => $record->animal?->id, 'name' => $record->animal?->name],
                'signed_at' => $record->signed_at,
                'subjective' => $record->subjective,
                'objective' => $record->objective,
                'assessment' => $record->assessment,
                'plan' => $record->plan,
            ],
        ]);
    }

    public function vaccinations(Request $request): JsonResponse
    {
        $this->owner($request);

        /** @var Collection<int, Vaccination> $rows */
        $rows = Vaccination::query()->with(['vaccine', 'animal'])
            ->orderByDesc('administered_at')->limit(self::LIMIT)->get();

        return response()->json([
            'data' => $rows->map(fn (Vaccination $v) => [
                'id' => $v->id,
                'animal_id' => $v->animal_id,
                'animal' => $v->animal?->name,
                'vaccine' => $v->vaccine?->getLocalizedName(),
                'administered_at' => $v->administered_at,
                'next_due_at' => $v->next_due_at,
                'is_due' => $v->isDue(),
                'is_overdue' => $v->isOverdue(),
                'certificate_number' => $v->certificate_number,
                'adverse_reaction' => $v->adverse_reaction,
            ])->values(),
        ]);
    }

    public function medications(Request $request): JsonResponse
    {
        $this->owner($request);

        /** @var Collection<int, Medication> $rows */
        $rows = Medication::query()->with('animal')->where('status', 'active')
            ->orderByDesc('started_at')->limit(self::LIMIT)->get();

        return response()->json([
            'data' => $rows->map(fn (Medication $m) => [
                'id' => $m->id,
                'animal_id' => $m->animal_id,
                'animal' => $m->animal?->name,
                'name' => $m->name,
                'active_ingredient' => $m->active_ingredient,
                'concentration' => $m->concentration,
                'route' => $m->route,
                'dose' => trim($m->dose_amount.' '.$m->dose_unit),
                'frequency' => $m->frequency,
                'duration' => $m->duration,
                'instructions' => $m->instructions,
                'started_at' => $m->started_at,
                'ended_at' => $m->ended_at,
            ])->values(),
        ]);
    }

    public function labResults(Request $request): JsonResponse
    {
        $owner = $this->owner($request);

        /** @var Collection<int, LabResult> $rows */
        $rows = LabResult::query()->with('animal')->where('status', 'completed')
            ->orderByDesc('reported_at')->limit(self::LIMIT)->get();

        $this->audit($owner, 'portal.lab_results_read', ['count' => $rows->count()]);

        return response()->json([
            'data' => $rows->map(fn (LabResult $r) => [
                'id' => $r->id,
                'animal' => $r->animal?->name,
                'test_name' => $r->test_name,
                'category' => $r->category,
                'reported_at' => $r->reported_at,
                'results' => $r->results,
                'abnormal_results' => $r->getAbnormalResults(),
                'interpretation' => $r->interpretation,
                'lab_name' => $r->lab_name,
            ])->values(),
        ]);
    }

    /** Copy of the owner's own data (GDPR access / portability); same allow-listed shapes as the reads above. */
    public function export(Request $request): JsonResponse
    {
        $owner = $this->owner($request);
        $part = fn (JsonResponse $r): mixed => $r->getData(true)['data'] ?? [];

        $this->audit($owner, 'portal.export');

        return response()->json(['data' => [
            'exported_at' => now()->toIso8601String(),
            'owner' => ['id' => $owner->id, 'name' => $owner->getFullName(), 'preferred_language' => $owner->preferred_language],
            'animals' => $part($this->animals($request)),
            'vaccinations' => $part($this->vaccinations($request)),
            'medications' => $part($this->medications($request)),
            'lab_results' => $part($this->labResults($request)),
        ]])->header('Cache-Control', 'no-store');
    }

    /** TB-14: the owner's own nickname and photo flag (the practice's `name` is never replaced). @return array<string, mixed> */
    private function ownerPart(Animal $a): array
    {
        return ['display_name' => $a->ownerProfile?->display_name, 'has_photo' => $a->ownerProfile?->photo_path !== null];
    }

    /** @return array<string, mixed> */
    private function animalSummary(Animal $a): array
    {
        return [
            'id' => $a->id,
            'name' => $a->name,
            'species' => $a->species?->getLocalizedName(),
            'species_code' => $a->species?->code,
            'breed' => $a->breed?->getLocalizedName(),
            'sex' => $a->sex,
            'age' => $a->getAge(),
            'microchip' => $a->microchip,
            'passport_number' => $a->passport_number,
            'weight_kg' => $a->weight_kg,
            'is_sterilized' => $a->is_sterilized,
            'medical_alerts' => $a->medical_alerts,
        ];
    }
}
