<?php

namespace Tests\Feature\Consent;

use App\Domain\Consent\ConsentSharingService;
use App\Domain\Consent\SharedRecordReader;
use App\Models\Animal;
use App\Models\AuditLog;
use App\Models\Consent;
use App\Models\Medication;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\Vaccination;
use App\Models\Vaccine;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

class ConsentSharingTest extends TestCase
{
    use PortFixtures;

    private Organization $source;

    private Organization $recipient;

    private Organization $outsider;

    private Owner $owner;

    private Animal $animal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->source = $this->makeOrg('Izvor');
        $this->recipient = $this->makeOrg('Primalac');
        $this->outsider = $this->makeOrg('Treca');
        $this->owner = $this->makeOwner($this->source, 'ana@example.test');
        $this->animal = $this->makeAnimal($this->source, $this->owner, 'Reks');

        $vet = $this->makeUser('vet-sharing@example.test');
        $vaccine = Vaccine::forceCreate(['code' => 'RAB', 'name' => 'Bijesnilo', 'route' => 'SC', 'is_core' => true]);
        Vaccination::forceCreate([
            'organization_id' => $this->source->id, 'animal_id' => $this->animal->id, 'owner_id' => $this->owner->id,
            'vaccine_id' => $vaccine->id, 'administered_by' => $vet->id, 'route' => 'SC', 'administered_at' => '2026-01-10 10:00:00', 'next_due_at' => '2027-01-10',
        ]);
        Medication::forceCreate([
            'organization_id' => $this->source->id, 'animal_id' => $this->animal->id, 'prescriber_id' => $vet->id, 'name' => 'Amoksicilin', 'route' => 'PO', 'frequency' => 'BID', 'status' => 'active', 'started_at' => '2026-02-01',
        ]);
    }

    private function sharing(): ConsentSharingService
    {
        return app(ConsentSharingService::class);
    }

    private function reader(): SharedRecordReader
    {
        return app(SharedRecordReader::class);
    }

    private function grant(array $categories = ['vaccinations'], ?CarbonImmutable $until = null): void
    {
        $this->sharing()->grant($this->owner, $this->animal, $this->recipient->id, $categories, 'second_opinion', $until);
    }

    #[Test]
    public function withoutAGrantTheRecipientReadsNothing(): void
    {
        $this->assertSame([], $this->reader()->read($this->recipient->id, $this->source->id, $this->animal->id, ['vaccinations']));
        $this->assertSame([], $this->sharing()->sharedWith($this->recipient->id));
    }

    #[Test]
    public function activeGrantAllowsOnlyTheGrantedCategoryToTheNamedRecipient(): void
    {
        $this->grant(['vaccinations']);

        $data = $this->reader()->read($this->recipient->id, $this->source->id, $this->animal->id, ['vaccinations', 'medications']);
        $this->assertArrayHasKey('vaccinations', $data);
        $this->assertArrayNotHasKey('medications', $data, 'Kategorija bez saglasnosti se ne čita.');
        $this->assertSame('Bijesnilo', $data['vaccinations'][0]['vaccine']);

        // Treća ambulanta nema saglasnost.
        $this->assertSame([], $this->reader()->read($this->outsider->id, $this->source->id, $this->animal->id, ['vaccinations']));
        // Ni primalac ne može čitati tuđu životinju drugim ID-em.
        $other = $this->makeAnimal($this->source, $this->owner, 'Maca');
        $this->assertSame([], $this->reader()->read($this->recipient->id, $this->source->id, $other->id, ['vaccinations']));
        // Primalac ne može "podmetnuti" drugi izvor.
        $this->assertSame([], $this->reader()->read($this->recipient->id, $this->outsider->id, $this->animal->id, ['vaccinations']));

        $this->assertSame([['source_organization_id' => $this->source->id, 'animal_id' => $this->animal->id, 'categories' => ['vaccinations'], 'expires_at' => $this->sharing()->activeFor($this->animal->id, $this->recipient->id, 'vaccinations')->expires_at->toDateTimeString()]], $this->sharing()->sharedWith($this->recipient->id));
        $this->assertSame([], $this->sharing()->sharedWith($this->outsider->id));
    }

    #[Test]
    public function revocationBlocksTheNextReadImmediately(): void
    {
        $this->grant(['vaccinations', 'medications']);
        $this->assertNotEmpty($this->reader()->read($this->recipient->id, $this->source->id, $this->animal->id, ['medications']));

        foreach (Consent::query()->get() as $grant) {
            $this->assertTrue($this->sharing()->revoke($grant));
        }

        $this->assertSame([], $this->reader()->read($this->recipient->id, $this->source->id, $this->animal->id, ['vaccinations', 'medications']));
        $this->assertFalse($this->sharing()->revoke(Consent::query()->firstOrFail()), 'Drugi opoziv ne radi ništa.');
        // Dokumentacija ambulante nije dirnuta.
        $this->assertSame(1, Vaccination::query()->count());
        $this->assertSame(2, AuditLog::query()->where('event_type', 'consent_grant.revoked')->count());
    }

    #[Test]
    public function expiryBlocksReadsAndTheCommandRecordsIt(): void
    {
        $this->grant(['vaccinations'], CarbonImmutable::now()->addDays(10));
        $this->assertNotEmpty($this->reader()->read($this->recipient->id, $this->source->id, $this->animal->id, ['vaccinations']));

        $this->travel(11)->days();
        $this->assertSame([], $this->reader()->read($this->recipient->id, $this->source->id, $this->animal->id, ['vaccinations']), 'Istekla saglasnost blokira čitanje i prije komande.');

        $this->artisan('consents:expire-shares')->assertSuccessful();
        $this->assertSame('expired', Consent::query()->firstOrFail()->status);
        $this->assertTrue(AuditLog::query()->where('event_type', 'consent_grant.expired')->exists());
    }

    #[Test]
    public function grantValidatesCategoriesOwnerRecipientAndExpiry(): void
    {
        $bad = [
            fn () => $this->sharing()->grant($this->owner, $this->animal, $this->recipient->id, [], 'referral'),
            fn () => $this->sharing()->grant($this->owner, $this->animal, $this->recipient->id, ['billing'], 'referral'),
            fn () => $this->sharing()->grant($this->owner, $this->animal, $this->recipient->id, ['vaccinations'], 'marketing'),
            fn () => $this->sharing()->grant($this->owner, $this->animal, $this->source->id, ['vaccinations'], 'referral'),
            fn () => $this->sharing()->grant($this->owner, $this->animal, 999999, ['vaccinations'], 'referral'),
            fn () => $this->sharing()->grant($this->owner, $this->animal, $this->recipient->id, ['vaccinations'], 'referral', CarbonImmutable::now()->subDay()),
            fn () => $this->sharing()->grant($this->owner, $this->animal, $this->recipient->id, ['vaccinations'], 'referral', CarbonImmutable::now()->addDays(400)),
            fn () => $this->sharing()->grant($this->makeOwner($this->source, 'drugi@example.test'), $this->animal, $this->recipient->id, ['vaccinations'], 'referral'),
        ];

        foreach ($bad as $i => $call) {
            try {
                $call();
                $this->fail("Slučaj {$i} je morao biti odbijen.");
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(0, Consent::query()->count());
    }

    #[Test]
    public function grantIsIdempotentPerCategoryAndAuditedWithoutClinicalContent(): void
    {
        $this->grant(['vaccinations']);
        $this->grant(['vaccinations']);
        $this->assertSame(1, Consent::query()->count());

        $this->reader()->read($this->recipient->id, $this->source->id, $this->animal->id, ['vaccinations']);

        $events = AuditLog::query()->whereIn('event_type', ['consent_grant.granted', 'shared_record.read', 'shared_record.accessed'])->orderBy('id')->get();
        $this->assertSame(['consent_grant.granted', 'shared_record.read', 'shared_record.accessed'], $events->pluck('event_type')->all());
        $this->assertSame([$this->source->id, $this->recipient->id, $this->source->id], $events->pluck('organization_id')->all());
        $dump = json_encode($events->toArray());
        $this->assertStringNotContainsString('Bijesnilo', $dump);
        $this->assertStringNotContainsString('ana@example.test', $dump);
    }

    #[Test]
    public function clinicalRecordCategoryExposesOnlySignedRecords(): void
    {
        $encounter = \DB::table('encounters')->insertGetId([
            'organization_id' => $this->source->id, 'animal_id' => $this->animal->id, 'owner_id' => $this->owner->id,
            'type' => 'consultation', 'status' => 'completed', 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach (['draft', 'signed'] as $status) {
            \DB::table('clinical_records')->insert([
                'organization_id' => $this->source->id, 'encounter_id' => $encounter, 'animal_id' => $this->animal->id, 'author_id' => $this->makeUser("a-$status@example.test")->id,
                'record_type' => 'soap', 'version' => $status === 'draft' ? 2 : 1, 'status' => $status, 'assessment' => "ocjena-$status", 'signed_at' => $status === 'signed' ? now() : null, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $this->grant(['clinical_record']);

        $rows = $this->reader()->read($this->recipient->id, $this->source->id, $this->animal->id, ['clinical_record'])['clinical_record'];

        $this->assertCount(1, $rows);
        $this->assertSame('ocjena-signed', $rows[0]['assessment']);
    }
}
