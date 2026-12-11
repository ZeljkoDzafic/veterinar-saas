<?php

namespace App\Domain\Reporting\Pdf;

use App\Models\ClinicalRecord;
use App\Models\Encounter;
use App\Models\InventoryMovement;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * PDF izvještaj pregleda (TD Aneks 3, 2.5): sažetak intervencije, usluge, aplicirana sredstva sa
 * serijom, anamneza, dijagnoza (procjena veterinara) i nalazi. Izvod iz evidencije ambulante, NE
 * zvanični obrazac: tačna polja obrazaca iz Aneksa 3, 2.10 nisu dostavljena i ovdje se ne izmišljaju.
 *
 * Uključuju se samo potpisani zapisi (signed/corrected); nacrt nije dio dokumenta. PDF se ne
 * sprema nigdje: generiše se na zahtjev i vraća se pozivaocu (nikad javni URL, nikad log sadržaja).
 */
class EncounterReport
{
    /** @return array<string, mixed> */
    public function data(Encounter $encounter): array
    {
        $encounter->loadMissing(['animal.species', 'animal.breed', 'owner', 'practitioner', 'organization', 'appointment.service']);

        $records = ClinicalRecord::query()
            ->where('encounter_id', $encounter->id)
            ->whereIn('status', ['signed', 'corrected'])
            ->orderBy('record_type')->orderBy('version')
            ->get();

        $applied = InventoryMovement::query()
            ->where('related_encounter_id', $encounter->id)
            ->whereIn('type', ['dispense', 'administration'])
            ->with(['inventoryItem', 'batch'])
            ->orderBy('occurred_at')
            ->get();

        $services = [];
        if ($encounter->appointment?->service !== null) {
            $services[] = ['name' => (string) $encounter->appointment->service->name, 'quantity' => 1];
        }
        if ($encounter->appointment_id !== null) {
            foreach (Invoice::query()->where('appointment_id', $encounter->appointment_id)->get() as $invoice) {
                foreach ((array) $invoice->line_items as $line) {
                    $services[] = ['name' => (string) ($line['description'] ?? ''), 'quantity' => $line['quantity'] ?? 1];
                }
            }
        }

        $animal = $encounter->animal;

        return [
            'organization' => [
                'name' => (string) $encounter->organization?->name,
                'address' => trim(($encounter->organization?->address ?? '').' '.($encounter->organization?->city ?? '')),
                'phone' => (string) $encounter->organization?->phone,
            ],
            'encounter' => [
                'id' => $encounter->id,
                'type' => (string) $encounter->type,
                'status' => (string) $encounter->status,
                'started_at' => $encounter->started_at?->format('d.m.Y H:i'),
                'ended_at' => $encounter->ended_at?->format('d.m.Y H:i'),
                'chief_complaint' => $encounter->chief_complaint,
                'history' => $encounter->history,
            ],
            'animal' => [
                'name' => (string) $animal?->name,
                'species' => (string) $animal?->species?->getLocalizedName(),
                'breed' => $animal?->breed?->getLocalizedName(),
                'sex' => (string) $animal?->sex,
                'birth_date' => $animal?->date_of_birth?->format('d.m.Y'),
                'microchip' => $animal?->microchip,
            ],
            'owner' => [
                'name' => trim(($encounter->owner?->first_name ?? '').' '.($encounter->owner?->last_name ?? '')),
                'city' => $encounter->owner?->city,
            ],
            'practitioner' => $encounter->practitioner?->getFullName(),
            'services' => $services,
            'records' => $records->map(fn (ClinicalRecord $r) => [
                'type' => (string) $r->record_type,
                'version' => $r->version,
                'signed_at' => $r->signed_at?->format('d.m.Y H:i'),
                'subjective' => $r->subjective,
                'objective' => $r->objective,
                'assessment' => $r->assessment,
                'plan' => $r->plan,
            ])->all(),
            'medications' => $encounter->medications()->orderBy('started_at')->get()->map(fn ($m) => [
                'name' => (string) $m->name,
                'route' => (string) $m->route,
                'dose' => trim(($m->dose_amount !== null ? rtrim(rtrim((string) $m->dose_amount, '0'), '.') : '').' '.($m->dose_unit ?? '')),
                'frequency' => (string) $m->frequency,
                'duration' => $m->duration,
                'batch_number' => $m->batch_number,
                'expiry_date' => $m->expiry_date?->format('d.m.Y'),
            ])->all(),
            'applied' => $applied->map(fn (InventoryMovement $m) => [
                'item' => (string) $m->inventoryItem?->name,
                'batch_number' => $m->batch?->batch_number,
                'expiry_date' => $m->batch?->expiry_date?->format('d.m.Y'),
                'quantity' => abs((float) $m->quantity),
                'unit' => (string) $m->unit,
            ])->all(),
            'lab_results' => $encounter->labResults()->where('status', '!=', 'cancelled')->get()->map(fn ($l) => [
                'test' => (string) $l->test_name,
                'status' => (string) $l->status,
                'reported_at' => $l->reported_at?->format('d.m.Y'),
                'results' => collect((array) $l->results)->map(fn ($r) => trim(($r['name'] ?? '').': '.($r['value'] ?? '').' '.($r['unit'] ?? '')))->filter()->values()->all(),
                'interpretation' => $l->interpretation,
            ])->all(),
            'generated_at' => now()->format('d.m.Y H:i'),
        ];
    }

    public function render(Encounter $encounter): string
    {
        return $this->pdf($this->data($encounter))->output();
    }

    /** @param  array<string, mixed>  $data */
    public function pdf(array $data): \Barryvdh\DomPDF\PDF
    {
        return Pdf::setOptions(['isRemoteEnabled' => false, 'isPhpEnabled' => false])
            ->loadView('pdf.encounter-report', ['d' => $data]);
    }

    public function filename(Encounter $encounter): string
    {
        return 'pregled-'.$encounter->id.'.pdf';
    }
}
