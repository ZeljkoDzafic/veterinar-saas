<?php

namespace App\Jobs;

use App\Jobs\Middleware\InSystemContext;
use App\Models\EmergencyCase;
use App\Services\EmergencyRoutingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessEmergencyTriage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The payload is the case id ONLY: no description, phone, name or coordinates are queued
     * (AGENTS rule 6/7; the worker reads the case itself).
     */
    public function __construct(public int|string $caseId) {}

    /** @return list<object> */
    public function middleware(): array
    {
        // Public intake cases belong to no organization yet: cross-tenant by design.
        return [new InSystemContext];
    }

    public function handle(EmergencyRoutingService $routingService): void
    {
        $case = EmergencyCase::withoutGlobalScopes()->find($this->caseId);
        if (! $case) {
            return;
        }

        // AI Triage - simplified rule-based for now
        $triageResult = $this->performTriage($case->description, $case->animal?->species?->code);

        $case->update([
            'triage_result' => $triageResult,
            'triage_urgency' => $triageResult['urgency'],
            'recommended_specialty' => $triageResult['specialty'],
            'triaged_at' => now(),
            'status' => 'triaged',
        ]);

        // Route to nearest practice
        $routingService->routeEmergencyCase($case);
    }

    protected function performTriage(string $description, ?string $species): array
    {
        $descriptionLower = strtolower($description);

        // Check red flags first
        $redFlags = config('triage.red_flags');
        foreach ($redFlags as $flagName => $flag) {
            if ($species !== null && $species !== '' && ! in_array($species, $flag['species'])) {
                continue;
            }

            foreach ($flag['keywords'] as $keyword) {
                if (str_contains($descriptionLower, strtolower($keyword))) {
                    return [
                        'urgency' => $flag['urgency'],
                        'category' => $flagName,
                        'duration_range' => $this->getDurationRange($flag['urgency']),
                        'specialty' => $this->getSpecialty($flagName),
                        'reasoning' => $flag['message'],
                        'confidence' => 0.95,
                        'red_flags' => [$flagName],
                    ];
                }
            }
        }

        // Default triage based on keywords
        $urgencyKeywords = [
            'emergency' => ['krvarenje', 'ne diše', 'svijest', 'kolaps', 'šok', 'udarac', 'pao'],
            'urgent' => ['bol', 'povraćanje', 'dijareja', 'ne jede', 'teško diše', 'otek'],
            'soon' => ['škrgu', 'svrbi', 'crvenilo', 'izljeva', 'promjena ponašanja'],
            'routine' => ['kontrola', 'vakcinacija', 'čepanje', 'pregled'],
        ];

        foreach ($urgencyKeywords as $urgency => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($descriptionLower, $keyword)) {
                    return [
                        'urgency' => $urgency,
                        'category' => 'general',
                        'duration_range' => $this->getDurationRange($urgency),
                        'specialty' => 'general_practice',
                        'reasoning' => "Prepoznat ključni pojmovi za {$urgency}: {$keyword}",
                        'confidence' => 0.7,
                        'red_flags' => [],
                    ];
                }
            }
        }

        // Default to urgent for safety
        return [
            'urgency' => 'urgent',
            'category' => 'general',
            'duration_range' => '1-2 h',
            'specialty' => 'general_practice',
            'reasoning' => 'Nema specifičnih ključnih pojmova, preporučena hitna procjena',
            'confidence' => 0.5,
            'red_flags' => [],
        ];
    }

    protected function getDurationRange(string $urgency): string
    {
        return match ($urgency) {
            'emergency' => '0-30 min',
            'urgent' => '30 min - 2 h',
            'soon' => '2-24 h',
            'routine' => '1-7 days',
            default => '1-2 h',
        };
    }

    protected function getSpecialty(string $category): string
    {
        return match ($category) {
            'GDV' => 'surgery',
            'ANAPHYLAXIS' => 'emergency_medicine',
            'DYSPNEA' => 'emergency_medicine',
            'URINARY_BLOCKAGE' => 'internal_medicine',
            'DYSTOCIA' => 'reproduction',
            'TOXICITY' => 'toxicology',
            'TRAUMA' => 'surgery',
            'SEIZURE' => 'neurology',
            'EYE_EMERGENCY' => 'ophthalmology',
            default => 'general_practice',
        };
    }
}
