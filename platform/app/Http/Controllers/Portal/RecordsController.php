<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ClinicalRecord;
use App\Models\Consent;
use App\Models\Encounter;
use App\Models\LabResult;
use App\Models\Medication;
use App\Models\Vaccination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RecordsController extends Controller
{
    public function animals(Request $request): JsonResponse
    {
        $owner = $request->user('portal')->owner;

        return response()->json([
            'data' => $owner->animals()->where('status', 'active')->with(['species', 'breed'])->get()->map(fn ($a) => [
                'id' => $a->id,
                'name' => $a->name,
                'species' => $a->species?->getLocalizedName(),
                'breed' => $a->breed?->getLocalizedName(),
                'sex' => $a->sex,
                'age' => $a->getAge(),
                'microchip' => $a->microchip,
                'passport_number' => $a->passport_number,
                'weight_kg' => $a->weight_kg,
                'is_sterilized' => $a->is_sterilized,
                'medical_alerts' => $a->medical_alerts,
            ]),
        ]);
    }

    public function animal(Request $request, string $animalId): JsonResponse
    {
        $owner = $request->user('portal')->owner;
        $animal = $owner->animals()
            ->with(['species', 'breed'])
            ->findOrFail($animalId);

        return response()->json([
            'data' => [
                'id' => $animal->id,
                'name' => $animal->name,
                'species' => $animal->species?->getLocalizedName(),
                'breed' => $animal->breed?->getLocalizedName(),
                'sex' => $animal->sex,
                'age' => $animal->getAge(),
                'microchip' => $animal->microchip,
                'passport_number' => $animal->passport_number,
                'weight_kg' => $animal->weight_kg,
                'is_sterilized' => $animal->is_sterilized,
                'medical_alerts' => $animal->medical_alerts,
            ],
        ]);
    }

    public function animalRecords(Request $request, string $animalId): JsonResponse
    {
        $owner = $request->user('portal')->owner;
        $animal = $owner->animals()->findOrFail($animalId);

        $encounters = Encounter::with(['clinicalRecords', 'practitioner', 'service'])
            ->where('animal_id', $animal->id)
            ->where('organization_id', app('tenant')->id)
            ->orderBy('started_at', 'desc')
            ->get();

        return response()->json([
            'data' => [
                'animal' => [
                    'id' => $animal->id,
                    'name' => $animal->name,
                    'species' => $animal->species?->getLocalizedName(),
                    'breed' => $animal->breed?->getLocalizedName(),
                    'age' => $animal->getAge(),
                ],
                'encounters' => $encounters->map(fn ($e) => [
                    'id' => $e->id,
                    'type' => $e->type,
                    'status' => $e->status,
                    'started_at' => $e->started_at,
                    'ended_at' => $e->ended_at,
                    'practitioner' => $e->practitioner?->getFullName(),
                    'service' => $e->service?->name,
                    'records' => $e->clinicalRecords->where('status', 'signed')->map(fn ($r) => [
                        'id' => $r->id,
                        'type' => $r->record_type,
                        'signed_at' => $r->signed_at,
                        'author' => $r->author->getFullName(),
                    ]),
                ]),
            ],
        ]);
    }

    public function clinicalRecord(Request $request, string $recordId): JsonResponse
    {
        $owner = $request->user('portal')->owner;

        $record = ClinicalRecord::with(['encounter', 'animal', 'author', 'anesthesiaRecord', 'surgeryRecord', 'hospitalizationRecord'])
            ->where('id', $recordId)
            ->whereHas('animal', fn ($q) => $q->where('owner_id', $owner->id))
            ->where('status', 'signed')
            ->firstOrFail();

        // Check consent for clinical_record
        $hasConsent = Consent::where('owner_id', $owner->id)
            ->where('purpose', 'clinical_record')
            ->where('status', 'active')
            ->where(function ($q) use ($record) {
                $q->whereNull('animal_id')->orWhere('animal_id', $record->animal_id);
            })
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->exists();

        if (! $hasConsent) {
            return response()->json(['message' => 'Nemate pristanko za pristup ovom zapisu'], 403);
        }

        return response()->json([
            'data' => [
                'id' => $record->id,
                'type' => $record->record_type,
                'encounter' => [
                    'id' => $record->encounter->id,
                    'type' => $record->encounter->type,
                    'started_at' => $record->encounter->started_at,
                ],
                'animal' => [
                    'id' => $record->animal->id,
                    'name' => $record->animal->name,
                ],
                'author' => $record->author->getFullName(),
                'signed_at' => $record->signed_at,
                'signed_by' => $record->signer?->getFullName(),
                'subjective' => $record->subjective,
                'objective' => $record->objective,
                'assessment' => $record->assessment,
                'plan' => $record->plan,
                'structured_data' => $record->structured_data,
                'anesthesia_record' => $record->anesthesiaRecord,
                'surgery_record' => $record->surgeryRecord,
                'hospitalization_record' => $record->hospitalizationRecord,
            ],
        ]);
    }

    public function vaccinations(Request $request): JsonResponse
    {
        $owner = $request->user('portal')->owner;

        $hasConsent = Consent::where('owner_id', $owner->id)
            ->where('purpose', 'vaccinations')
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->exists();

        if (! $hasConsent) {
            return response()->json(['message' => 'Nemate pristanko za pristup vakcinacijama'], 403);
        }

        $vaccinations = Vaccination::with(['vaccine', 'animal', 'administrator'])
            ->whereHas('animal', fn ($q) => $q->where('owner_id', $owner->id))
            ->orderBy('administered_at', 'desc')
            ->get();

        return response()->json([
            'data' => $vaccinations->map(fn ($v) => [
                'id' => $v->id,
                'animal' => $v->animal->name,
                'vaccine' => $v->vaccine->getLocalizedName(),
                'administered_at' => $v->administered_at,
                'next_due_at' => $v->next_due_at,
                'is_due' => $v->isDue(),
                'is_overdue' => $v->isOverdue(),
                'certificate_number' => $v->certificate_number,
                'certificate_qr_hash' => $v->certificate_qr_hash,
                'adverse_reaction' => $v->adverse_reaction,
            ]),
        ]);
    }

    public function medications(Request $request): JsonResponse
    {
        $owner = $request->user('portal')->owner;

        $hasConsent = Consent::where('owner_id', $owner->id)
            ->where('purpose', 'medications')
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->exists();

        if (! $hasConsent) {
            return response()->json(['message' => 'Nemate pristanko za pristup lijekovima'], 403);
        }

        $medications = Medication::with(['animal', 'prescriber'])
            ->whereHas('animal', fn ($q) => $q->where('owner_id', $owner->id))
            ->where('status', 'active')
            ->orderBy('started_at', 'desc')
            ->get();

        return response()->json([
            'data' => $medications->map(fn ($m) => [
                'id' => $m->id,
                'animal' => $m->animal->name,
                'name' => $m->name,
                'active_ingredient' => $m->active_ingredient,
                'concentration' => $m->concentration,
                'route' => $m->route,
                'dose' => $m->dose_amount.' '.$m->dose_unit,
                'frequency' => $m->frequency,
                'duration' => $m->duration,
                'instructions' => $m->instructions,
                'started_at' => $m->started_at,
                'ended_at' => $m->ended_at,
                'is_controlled' => $m->is_controlled,
                'is_cri' => $m->is_cri,
            ]),
        ]);
    }

    public function labResults(Request $request): JsonResponse
    {
        $owner = $request->user('portal')->owner;

        $hasConsent = Consent::where('owner_id', $owner->id)
            ->where('purpose', 'lab_results')
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->exists();

        if (! $hasConsent) {
            return response()->json(['message' => 'Nemate pristanko za pristup lab. nalazima'], 403);
        }

        $results = LabResult::with(['animal', 'encounter'])
            ->whereHas('animal', fn ($q) => $q->where('owner_id', $owner->id))
            ->where('status', 'completed')
            ->orderBy('reported_at', 'desc')
            ->get();

        return response()->json([
            'data' => $results->map(fn ($r) => [
                'id' => $r->id,
                'animal' => $r->animal->name,
                'test_name' => $r->test_name,
                'category' => $r->category,
                'reported_at' => $r->reported_at,
                'results' => $r->results,
                'has_abnormal' => $r->hasAbnormalResults(),
                'abnormal_results' => $r->getAbnormalResults(),
                'interpretation' => $r->interpretation,
                'lab_name' => $r->lab_name,
            ]),
        ]);
    }
}
