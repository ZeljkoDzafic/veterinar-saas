<?php

namespace Tests\Feature\Clinical;

use App\Models\Animal;
use App\Models\ClinicalRecord;
use App\Models\Encounter;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\Species;
use App\Models\User;
use App\Models\Vaccination;
use App\Models\Vaccine;
use App\Support\Tenancy\TenantContext;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SoapImmutabilityTest extends TestCase
{
    protected Organization $orgA;

    protected Organization $orgB;

    protected User $vet;

    protected Animal $animalA;

    protected Owner $ownerA;

    protected Encounter $encounterA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->vet = User::forceCreate([
            'first_name' => 'Dr',
            'last_name' => 'Vet',
            'email' => 'vet-soap@example.test',
            'password' => bcrypt('password'),
            'status' => 'active',
        ]);
        $this->actingAs($this->vet);

        $this->orgA = Organization::forceCreate([
            'name' => 'Ordinacija A',
            'slug' => 'soap-a',
            'status' => 'active',
        ]);
        $this->orgB = Organization::forceCreate([
            'name' => 'Ordinacija B',
            'slug' => 'soap-b',
            'status' => 'active',
        ]);

        $species = Species::create([
            'code' => 'FELINE',
            'category' => 'companion',
            'name' => ['bs' => 'Mačka'],
        ]);

        $this->ownerA = Owner::forceCreate([
            'organization_id' => $this->orgA->id,
            'first_name' => 'Ana',
            'last_name' => 'Anić',
            'is_active' => true,
        ]);

        $this->animalA = Animal::forceCreate([
            'organization_id' => $this->orgA->id,
            'owner_id' => $this->ownerA->id,
            'species_id' => $species->id,
            'name' => 'Maca',
            'sex' => 'female',
            'status' => 'active',
        ]);

        $this->encounterA = Encounter::forceCreate([
            'organization_id' => $this->orgA->id,
            'animal_id' => $this->animalA->id,
            'owner_id' => $this->ownerA->id,
            'type' => 'consultation',
            'status' => 'in_progress',
            'started_at' => now(),
        ]);
    }

    protected function makeSignedSoap(): ClinicalRecord
    {
        $record = ClinicalRecord::forceCreate([
            'organization_id' => $this->orgA->id,
            'encounter_id' => $this->encounterA->id,
            'animal_id' => $this->animalA->id,
            'author_id' => $this->vet->id,
            'record_type' => 'soap',
            'status' => 'draft',
            'subjective' => 'Kašalj',
            'objective' => 'Temp 38.9',
            'assessment' => 'Infekcija',
            'plan' => 'Antibiotik',
            'version' => 1,
        ]);

        $record->sign($this->vet);

        return $record->fresh();
    }

    #[Test]
    public function signedRecordCannotBeModifiedOrDeleted(): void
    {
        app(TenantContext::class)->setTenant($this->orgA);
        $record = $this->makeSignedSoap();

        $this->assertTrue($record->verifySignature());

        try {
            $record->update(['subjective' => 'Neka druga žalba']);
            $this->fail('Očekivan RuntimeException pri izmjeni potpisanog zapisa.');
        } catch (\RuntimeException) {
            $this->assertSame('Kašalj', $record->fresh()->subjective);
            $this->assertTrue($record->fresh()->verifySignature());
        }

        $this->expectException(\RuntimeException::class);
        $record->delete();
    }

    #[Test]
    public function correctionCreatesSignableNewVersionAndPreservesOriginal(): void
    {
        app(TenantContext::class)->setTenant($this->orgA);
        $record = $this->makeSignedSoap();

        $newVersion = $record->correct(
            ['assessment' => 'Virusna infekcija'],
            'Pogrešna procjena',
            $this->vet
        );

        $this->assertSame('draft', $newVersion->status);
        $this->assertSame(2, $newVersion->version);
        $this->assertSame($record->id, $newVersion->previous_version_id);
        $this->assertSame('Virusna infekcija', $newVersion->assessment);

        $original = $record->fresh();
        $this->assertSame('corrected', $original->status);
        $this->assertSame('Infekcija', $original->assessment);
        $this->assertNotNull($original->signature_hash);

        $newVersion->sign($this->vet);
        $this->assertTrue($newVersion->fresh()->verifySignature());
    }

    #[Test]
    public function vaccinationWithCertificateBlocksClinicalEditsButAllowsNotes(): void
    {
        app(TenantContext::class)->setTenant($this->orgA);

        $vaccine = Vaccine::forceCreate([
            'code' => 'RABIES-001',
            'name' => 'Rabies vaccine',
            'route' => 'SC',
        ]);

        $vaccination = Vaccination::forceCreate([
            'organization_id' => $this->orgA->id,
            'animal_id' => $this->animalA->id,
            'owner_id' => $this->ownerA->id,
            'encounter_id' => $this->encounterA->id,
            'vaccine_id' => $vaccine->id,
            'administered_by' => $this->vet->id,
            'route' => 'SC',
            'administered_at' => now(),
            'certificate_number' => null,
        ]);

        // Izdavanje certifikata zaključava evidenciju primjene.
        $vaccination->update(['certificate_number' => 'VAC-2026-TEST-000001']);

        try {
            $vaccination->update(['route' => 'IM']);
            $this->fail('Očekivan RuntimeException pri izmjeni vakcinacije sa certifikatom.');
        } catch (\RuntimeException) {
            $this->assertSame('SC', $vaccination->fresh()->route);
        }

        $vaccination->fresh()->update(['adverse_reaction' => 'Blaga oteklina na mjestu uboda']);
        $this->assertSame('Blaga oteklina na mjestu uboda', $vaccination->fresh()->adverse_reaction);
    }

    #[Test]
    public function tenantBCannotFindTenantARecords(): void
    {
        app(TenantContext::class)->setTenant($this->orgA);
        $record = $this->makeSignedSoap();

        app(TenantContext::class)->setTenant($this->orgB);

        $this->assertNull(ClinicalRecord::query()->find($record->id));
        $this->assertSame(0, ClinicalRecord::query()->count());
    }
}
