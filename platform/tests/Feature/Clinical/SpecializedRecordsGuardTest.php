<?php

namespace Tests\Feature\Clinical;

use App\Models\AnesthesiaRecord;
use App\Models\Animal;
use App\Models\ClinicalRecord;
use App\Models\Encounter;
use App\Models\HospitalizationRecord;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\Species;
use App\Models\SurgeryRecord;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SpecializedRecordsGuardTest extends TestCase
{
    protected Organization $orgA;

    protected User $vet;

    protected Animal $animalA;

    protected Encounter $encounterA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->vet = User::forceCreate([
            'first_name' => 'Dr',
            'last_name' => 'Vet',
            'email' => 'vet-special@example.test',
            'password' => bcrypt('password'),
            'status' => 'active',
        ]));

        $this->orgA = Organization::forceCreate([
            'name' => 'Ordinacija A',
            'slug' => 'special-a',
            'status' => 'active',
        ]);

        $species = Species::create([
            'code' => 'CANINE',
            'category' => 'companion',
            'name' => ['bs' => 'Pas'],
        ]);
        $owner = Owner::forceCreate([
            'organization_id' => $this->orgA->id,
            'first_name' => 'Ana',
            'last_name' => 'Anić',
            'is_active' => true,
        ]);
        $this->animalA = Animal::forceCreate([
            'organization_id' => $this->orgA->id,
            'owner_id' => $owner->id,
            'species_id' => $species->id,
            'name' => 'Rex',
            'sex' => 'male',
            'status' => 'active',
        ]);
        $this->encounterA = Encounter::forceCreate([
            'organization_id' => $this->orgA->id,
            'animal_id' => $this->animalA->id,
            'owner_id' => $owner->id,
            'type' => 'surgery',
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        app(TenantContext::class)->setTenant($this->orgA);
    }

    protected function parentRecord(string $type): ClinicalRecord
    {
        return ClinicalRecord::forceCreate([
            'organization_id' => $this->orgA->id,
            'encounter_id' => $this->encounterA->id,
            'animal_id' => $this->animalA->id,
            'author_id' => $this->vet->id,
            'record_type' => $type,
            'status' => 'draft',
            'version' => 1,
        ]);
    }

    #[Test]
    public function specializedRecordsAreEditableWhileParentIsDraftAndLockedAfterSigning(): void
    {
        $parent = $this->parentRecord('anesthesia');

        $anesthesia = AnesthesiaRecord::forceCreate([
            'clinical_record_id' => $parent->id,
            'organization_id' => $this->orgA->id,
            'animal_id' => $this->animalA->id,
            'anesthetist_id' => $this->vet->id,
            'started_at' => now(),
            'premedication' => 'Acepromazin',
        ]);

        $anesthesia->update(['premedication' => 'Acepromazin + butorfanol']);
        $this->assertSame('Acepromazin + butorfanol', $anesthesia->fresh()->premedication);

        $parent->sign($this->vet);

        $this->expectException(\RuntimeException::class);
        $anesthesia->fresh()->update(['premedication' => 'Pokušaj naknadne izmjene']);
    }

    #[Test]
    public function cannotCreateOrDeleteSpecializedRecordUnderSignedParent(): void
    {
        $parent = $this->parentRecord('hospitalization');
        $hospitalization = HospitalizationRecord::forceCreate([
            'clinical_record_id' => $parent->id,
            'organization_id' => $this->orgA->id,
            'animal_id' => $this->animalA->id,
            'attending_vet_id' => $this->vet->id,
            'admitted_at' => now(),
            'admission_reason' => 'Dehidracija',
        ]);

        $parent->sign($this->vet);

        try {
            SurgeryRecord::forceCreate([
                'clinical_record_id' => $parent->id,
                'organization_id' => $this->orgA->id,
                'animal_id' => $this->animalA->id,
                'surgeon_id' => $this->vet->id,
                'procedure_name' => 'Naknadni zahvat',
                'started_at' => now(),
            ]);
            $this->fail('Očekivan RuntimeException pri kreiranju pod potpisanim roditeljem.');
        } catch (\RuntimeException) {
            $this->assertSame(0, SurgeryRecord::query()->count());
        }

        $this->expectException(\RuntimeException::class);
        $hospitalization->fresh()->delete();
    }
}
