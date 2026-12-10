<?php

namespace App\Domain\Privacy;

use App\Models\Animal;
use App\Models\Appointment;
use App\Models\Consent;
use App\Models\Deworming;
use App\Models\Invoice;
use App\Models\LabResult;
use App\Models\MarketingConsent;
use App\Models\Medication;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\Vaccination;
use App\Support\Privacy\OrganizationRunner;
use App\Support\Privacy\PrivacyAudit;
use App\Support\Tenancy\TenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Izvoz podataka vlasnika i njegovih životinja u JSON (pravo na pristup/prenosivost).
 *
 * Obuhvata sve ambulante u kojima postoji vlasnik sa tom adresom. Svaka ambulanta se čita u
 * vlastitom kontekstu (RLS). Izvoz ne uključuje: interne napomene osoblja, potpise, ključeve i
 * tuđe podatke; klinički tekst (SOAP) je zapis ambulante i nije dio ovog izvoza (NEPOTVRĐENO da
 * li ga zakon traži; zahtjev za karton ide ambulanti).
 */
class OwnerExportService
{
    public const FORMAT_VERSION = 1;

    public function __construct(
        private readonly OrganizationRunner $runner,
        private readonly OwnerAnonymizer $owners,
        private readonly PrivacyAudit $audit,
    ) {}

    /** @return array<string, mixed> */
    public function exportByEmail(string $email): array
    {
        $practices = [];

        foreach ($this->runner->organizationIds() as $organizationId) {
            $practice = $this->runner->run($organizationId, fn () => $this->practiceBundle($organizationId, $email));

            if ($practice !== null) {
                $practices[] = $practice;
            }
        }

        return [
            'format_version' => self::FORMAT_VERSION,
            'generated_at' => now()->toIso8601String(),
            'subject' => $email,
            'practices' => $practices,
        ];
    }

    /** @return array<string, mixed>|null */
    private function practiceBundle(int $organizationId, string $email): ?array
    {
        $owners = $this->owners->ownersByEmail($organizationId, $email);

        if ($owners === []) {
            return null;
        }

        $ownerIds = array_map(fn (Owner $o) => $o->id, $owners);
        $animals = Animal::withTrashed()->withoutGlobalScope(TenantScope::class)
            ->where('organization_id', $organizationId)->whereIn('owner_id', $ownerIds)->get();
        $animalIds = $animals->pluck('id')->all();

        $scoped = fn (string $model): Builder => $model::query()->withoutGlobalScope(TenantScope::class)->where('organization_id', $organizationId);

        $practiceName = Organization::withoutGlobalScopes()->whereKey($organizationId)->value('name');

        foreach ($owners as $owner) {
            $this->audit->record($organizationId, 'owner.exported', $owner, ['format_version' => self::FORMAT_VERSION]);
        }

        return [
            'practice' => ['id' => $organizationId, 'name' => $practiceName],
            'owners' => array_map(fn (Owner $o) => $this->pick($o, ['id', 'first_name', 'last_name', 'email', 'phone', 'address', 'city', 'postal_code', 'country_code', 'preferred_language', 'marketing_opt_in', 'created_at']), $owners),
            'animals' => $animals->map(fn (Animal $a) => $this->pick($a, ['id', 'owner_id', 'name', 'species_id', 'breed_id', 'microchip', 'passport_number', 'sex', 'date_of_birth', 'date_of_death', 'status', 'weight_kg', 'color', 'is_sterilized', 'sterilized_at', 'medical_alerts']))->all(),
            'vaccinations' => $this->rows($scoped(Vaccination::class)->whereIn('animal_id', $animalIds), ['id', 'animal_id', 'vaccine_id', 'administered_at', 'next_due_at', 'is_booster', 'certificate_number']),
            'dewormings' => $this->rows($scoped(Deworming::class)->whereIn('animal_id', $animalIds), ['id', 'animal_id', 'product_name', 'active_ingredient', 'administered_at', 'next_due_at']),
            'medications' => $this->rows($scoped(Medication::class)->whereIn('animal_id', $animalIds), ['id', 'animal_id', 'name', 'active_ingredient', 'dose_amount', 'dose_unit', 'frequency', 'duration', 'status', 'started_at', 'ended_at']),
            'lab_results' => $this->rows($scoped(LabResult::class)->whereIn('animal_id', $animalIds), ['id', 'animal_id', 'test_name', 'category', 'status', 'collected_at', 'reported_at', 'results']),
            'appointments' => $this->rows($scoped(Appointment::class)->whereIn('owner_id', $ownerIds), ['id', 'animal_id', 'status', 'starts_at', 'ends_at', 'reason']),
            'invoices' => $this->rows($scoped(Invoice::class)->whereIn('owner_id', $ownerIds), ['id', 'invoice_number', 'type', 'status', 'issue_date', 'total', 'currency']),
            'consents' => $this->rows($scoped(Consent::class)->whereIn('owner_id', $ownerIds), ['id', 'purpose', 'status', 'granted_at', 'expires_at', 'revoked_at']),
            'marketing_consents' => $this->rows($scoped(MarketingConsent::class)->whereIn('owner_id', $ownerIds), ['id', 'purpose', 'source', 'notice_version', 'granted_at', 'revoked_at']),
        ];
    }

    /**
     * @param  Builder<Model>  $query
     * @param  list<string>  $fields
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query, array $fields): array
    {
        return $query->get()->map(fn (Model $m) => $this->pick($m, $fields))->all();
    }

    /**
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    private function pick(Model $model, array $fields): array
    {
        $out = [];
        foreach ($fields as $field) {
            $out[$field] = $model->getAttribute($field);
        }

        return json_decode((string) json_encode($out), true) ?? [];
    }
}
