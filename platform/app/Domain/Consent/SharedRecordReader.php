<?php

namespace App\Domain\Consent;

use App\Models\Animal;
use App\Models\ClinicalRecord;
use App\Models\LabResult;
use App\Models\Medication;
use App\Models\Vaccination;
use App\Support\Privacy\OrganizationRunner;
use App\Support\Privacy\PrivacyAudit;
use App\Support\Tenancy\TenantScope;
use Illuminate\Database\Eloquent\Model;

/**
 * Čitanje kartona životinje druge ambulante, ISKLJUČIVO uz aktivnu saglasnost (Ustav §2).
 *
 * Provjera saglasnosti se radi PRI SVAKOM čitanju (opoziv blokira odmah, zakašnjeli poslovi ne
 * zaobilaze); čita se samo kategorija koja je u saglasnosti. Čitanje izvornih tabela ide kroz
 * `OrganizationRunner::run($izvor)`: to je jedini, uzak i auditiran prelaz konteksta, a ne
 * izuzimanje iz RLS-a. Audit u OBJE ambulante (primalac: ko je čitao; izvor: da je kartonu
 * pristupljeno), bez kliničkog sadržaja.
 *
 * Ko u ambulanti primaoca smije pozvati čitač odlučuje pozivalac (članstvo, uloga); TODO nakon
 * sigurnosne grane: Policy (tasks.md E-03).
 */
class SharedRecordReader
{
    public function __construct(
        private readonly OrganizationRunner $runner,
        private readonly ConsentSharingService $sharing,
        private readonly PrivacyAudit $audit,
    ) {}

    /**
     * @param  list<string>  $categories
     * @return array<string, mixed> prazan niz ako nijedna tražena kategorija nije podijeljena
     */
    public function read(int $recipientOrganizationId, int $sourceOrganizationId, int $animalId, array $categories, ?int $userId = null): array
    {
        $result = [];
        $granted = [];

        foreach ($categories as $category) {
            if (! in_array($category, ConsentSharingService::CATEGORIES, true)) {
                continue;
            }

            $grant = $this->runner->run($sourceOrganizationId, fn () => $this->sharing->activeFor($animalId, $recipientOrganizationId, $category));

            if ($grant === null || $grant->organization_id !== $sourceOrganizationId) {
                continue;
            }

            $granted[$category] = $grant;
        }

        if ($granted === []) {
            return [];
        }

        $result = $this->runner->run($sourceOrganizationId, function () use ($granted, $animalId, $sourceOrganizationId): array {
            $animal = Animal::query()->withoutGlobalScope(TenantScope::class)
                ->where('organization_id', $sourceOrganizationId)->find($animalId);

            if (! $animal instanceof Animal) {
                return [];
            }

            $out = ['animal' => ['name' => $animal->name, 'species_id' => $animal->species_id, 'sex' => $animal->sex, 'date_of_birth' => $animal->date_of_birth?->toDateString()]];
            $scoped = fn (string $model) => $model::query()->withoutGlobalScope(TenantScope::class)
                ->where('organization_id', $sourceOrganizationId)->where('animal_id', $animalId);

            foreach (array_keys($granted) as $category) {
                $out[$category] = match ($category) {
                    'vaccinations' => $this->pick($scoped(Vaccination::class)->with('vaccine')->orderBy('administered_at')->get(), ['administered_at', 'next_due_at', 'is_booster'], fn (Vaccination $v) => ['vaccine' => $v->vaccine?->name]),
                    'medications' => $this->pick($scoped(Medication::class)->orderBy('started_at')->get(), ['name', 'active_ingredient', 'dose_amount', 'dose_unit', 'frequency', 'status', 'started_at', 'ended_at']),
                    'lab_results' => $this->pick($scoped(LabResult::class)->orderBy('collected_at')->get(), ['test_name', 'category', 'status', 'collected_at', 'reported_at', 'results']),
                    // Samo potpisani zapisi; nacrti nisu zapis ambulante.
                    'clinical_record' => $this->pick($scoped(ClinicalRecord::class)->where('status', 'signed')->orderBy('signed_at')->get(), ['record_type', 'subjective', 'objective', 'assessment', 'plan', 'signed_at']),
                    default => [],
                };
            }

            return $out;
        });

        if ($result === []) {
            return [];
        }

        $meta = ['source_organization_id' => $sourceOrganizationId, 'recipient_organization_id' => $recipientOrganizationId, 'animal_id' => $animalId, 'categories' => array_keys($granted)];
        $sample = reset($granted);
        $this->runner->run($recipientOrganizationId, fn () => $this->audit->record($recipientOrganizationId, 'shared_record.read', $sample, $meta, $userId));
        $this->runner->run($sourceOrganizationId, fn () => $this->audit->record($sourceOrganizationId, 'shared_record.accessed', $sample, $meta, $userId));

        return $result;
    }

    /**
     * @param  iterable<Model>  $rows
     * @param  list<string>  $fields
     * @param  (callable(Model): array<string, mixed>)|null  $extra
     * @return list<array<string, mixed>>
     */
    private function pick(iterable $rows, array $fields, ?callable $extra = null): array
    {
        $out = [];

        foreach ($rows as $row) {
            $item = [];
            foreach ($fields as $field) {
                $item[$field] = $row->getAttribute($field);
            }
            $out[] = json_decode((string) json_encode($item + ($extra !== null ? $extra($row) : [])), true) ?? [];
        }

        return $out;
    }
}
