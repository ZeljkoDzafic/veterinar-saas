<?php

namespace App\Http\Controllers\Portal;

use App\Models\LabSample;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Uzorci koje je vlasnik predao na analizu. Vidljivi tek kad ih veterinar oslobodi
 * (`released_to_owner`, RLS lab_samples_owner_select). Rezultati su informacija, ne dijagnoza.
 */
class SamplesController extends PortalController
{
    public function index(Request $request): JsonResponse
    {
        $this->owner($request);

        /** @var Collection<int, LabSample> $rows */
        $rows = LabSample::query()->with(['animal', 'herdAnimal', 'farm'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByDesc('collected_at')->limit(200)->get();

        return response()->json(['data' => $rows->map(fn (LabSample $s) => $this->shape($s, false))->values()]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $owner = $this->owner($request);
        $sample = LabSample::query()->with(['animal', 'herdAnimal', 'farm'])->findOrFail($id);

        $this->audit($owner, 'portal.sample_read', ['sample_id' => $sample->id]);

        return response()->json(['data' => $this->shape($sample, true)]);
    }

    /** @return array<string, mixed> */
    private function shape(LabSample $s, bool $detail): array
    {
        $base = [
            'id' => $s->id,
            'sample_code' => $s->sample_code,
            'sample_type' => $s->sample_type,
            'subject' => $s->animal?->name ?? ($s->herdAnimal !== null ? $s->herdAnimal->ear_tag : $s->farm?->name),
            'collected_at' => $s->collected_at,
            'collected_by' => $s->collected_by_name,
            'tests_requested' => $s->tests_requested ?? [],
            'status' => $s->status,
            'external_lab_name' => $s->external_lab_name,
            'sent_to_lab_at' => $s->sent_to_lab_at,
            'reported_at' => $s->reported_at,
            'has_pdf' => $s->result_document_id !== null,
            'has_abnormal_results' => $s->abnormalResults() !== [],
        ];

        if (! $detail) {
            return $base;
        }

        return $base + [
            'results' => $s->status === 'completed' ? ($s->results ?? []) : [],
            'veterinarian_note' => $s->veterinarian_note,
            'document_id' => $s->result_document_id,
            'disclaimer' => __('owner_portal.results_disclaimer'),
        ];
    }
}
