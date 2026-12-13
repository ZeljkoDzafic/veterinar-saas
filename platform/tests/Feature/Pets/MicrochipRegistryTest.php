<?php

namespace Tests\Feature\Pets;

use App\Domain\Clinical\AnimalChartService;
use App\Domain\Pets\MicrochipLookup;
use App\Domain\Pets\Registry\AnimalRegistryGateway;
use App\Domain\Pets\Registry\AnimalRegistryService;
use App\Domain\Pets\Registry\NullRegistryGateway;
use App\Domain\Pets\Registry\RegistryLookupResult;
use App\Domain\Pets\Registry\RegistryOwnershipChange;
use App\Domain\Pets\Registry\RegistryUnavailableException;
use App\Models\Animal;
use App\Models\LostPetReport;
use App\Models\Organization;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\DeterministicThrottle;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\TenderFixtures;
use Tests\TestCase;

/** E-05: registry gateway (fail-closed), search by chip without leaking other practices, duplicate warning, public lookup. */
class MicrochipRegistryTest extends TestCase
{
    use DeterministicThrottle, TenderFixtures, UsesRlsRole;

    protected function setUp(): void
    {
        parent::setUp();
        $this->isolateThrottleAndClock();
    }

    private const CHIP = '977200000012345';

    private function animalWithChip(Organization $org, string $chip = self::CHIP, string $name = 'Reks'): Animal
    {
        $animal = $this->makeAnimal($org, $this->makeOwner($org, Str::random(6).'@example.test'), $name);
        $animal->forceFill(['microchip' => $chip])->save();

        return $animal;
    }

    #[Test]
    public function theDefaultRegistryIsNullFailClosedAndNeverTouchesTheNetwork(): void
    {
        Http::preventStrayRequests();
        $gateway = $this->app->make(AnimalRegistryGateway::class);

        $this->assertInstanceOf(NullRegistryGateway::class, $gateway);
        $this->assertFalse($gateway->available());
        $this->assertSame(RegistryLookupResult::UNAVAILABLE, $gateway->lookup(self::CHIP)->status);
        $this->assertFalse($gateway->lookup(self::CHIP)->isAvailable());

        foreach ([
            fn () => $gateway->reportOwnership(new RegistryOwnershipChange(self::CHIP, RegistryOwnershipChange::TRANSFER, CarbonImmutable::now())),
            fn () => $gateway->verify(self::CHIP),
        ] as $call) {
            try {
                $call();
                $this->fail('the Null registry must refuse');
            } catch (RegistryUnavailableException $e) {
                $this->assertStringNotContainsString(self::CHIP, $e->getMessage());
            }
        }
        Http::assertNothingSent();

        // any other driver value still resolves to the Null gateway (no real adapter exists)
        config(['registry.driver' => 'something-else']);
        $this->assertInstanceOf(NullRegistryGateway::class, $this->app->make(AnimalRegistryGateway::class));
    }

    #[Test]
    public function aTransferIsAuditedAndTheMissingRegistryReportIsRecordedAsSkippedNotAsSent(): void
    {
        $org = $this->makeOrg('Prijenos čipa');
        $animal = $this->animalWithChip($org);
        $new = $this->makeOwner($org, 'novi-vlasnik@example.test', 'Novi');

        app(AnimalChartService::class)->transferOwnership($animal, $new);

        $events = DB::table('audit_logs')->whereIn('event_type', ['animal.ownership_transferred', 'animal.registry_report_skipped', 'animal.registry_reported'])->pluck('event_type')->all();
        $this->assertEqualsCanonicalizing(['animal.ownership_transferred', 'animal.registry_report_skipped'], $events);
        $skipped = DB::table('audit_logs')->where('event_type', 'animal.registry_report_skipped')->first();
        $this->assertStringNotContainsString(self::CHIP, (string) $skipped->metadata, 'the chip number is not written to the audit trail');
        $this->assertSame('skipped', app(AnimalRegistryService::class)->reportOwnershipChange($animal->refresh(), 'transfer'));

        $noChip = $this->makeAnimal($org, $new, 'Bez čipa');
        $this->assertSame('no_microchip', app(AnimalRegistryService::class)->reportOwnershipChange($noChip, 'transfer'));
    }

    #[Test]
    public function theChipFormatIsFifteenDigitsAndNoChecksumIsInvented(): void
    {
        $this->assertSame(self::CHIP, AnimalChartService::normalizeMicrochip('977 200-000 012345'));
        $this->assertNull(AnimalChartService::normalizeMicrochip('97720000001234'));
        $this->assertNull(AnimalChartService::normalizeMicrochip('9772000000123456'));
        $this->assertNull(AnimalChartService::normalizeMicrochip('97720000001234A'));
        // ISO 11784/11785 has no check digit in the 15-digit number: two arbitrary valid-length numbers are both accepted
        $this->assertSame('000000000000000', AnimalChartService::normalizeMicrochip('000000000000000'));
        $this->assertSame('123456789012345', AnimalChartService::normalizeMicrochip('123456789012345'));
    }

    #[Test]
    public function searchByChipSeesOnlyTheOwnPracticeEvenWhenAnotherPracticeHasTheSameChip(): void
    {
        [$a, $b] = $this->asOwner(function () {
            $a = $this->makeOrg('Čip A');
            $b = $this->makeOrg('Čip B');
            $this->animalWithChip($a, self::CHIP, 'Pas A');
            $this->animalWithChip($b, self::CHIP, 'Pas B');

            return [$a, $b];
        });
        $this->actAsAppRole();
        $this->setDbContext($a->id);
        app(TenantContext::class)->setTenant($a);

        $found = app(MicrochipLookup::class)->inPractice('977-200-000-012345');
        $this->assertCount(1, $found);
        $this->assertSame('Pas A', $found[0]->name);
        // a standalone practice learns nothing about the other practice
        $this->assertSame([], app(MicrochipLookup::class)->inGroup($a, self::CHIP));
        $this->assertSame(['in_practice' => 1, 'in_group' => []], app(MicrochipLookup::class)->duplicateWarnings($a, self::CHIP));
        $this->assertSame(0, app(MicrochipLookup::class)->duplicateWarnings($a, self::CHIP, $found[0]->id)['in_practice']);
    }

    #[Test]
    public function aGroupLearnsOnlyTheNameOfASisterUnitNeverTheAnimalOrTheOwner(): void
    {
        [$hq, $clinic1, $clinic2, $outsider] = $this->asOwner(function () {
            $hq = $this->makeHeadquarters('Centrala čip');
            $c1 = $this->makeUnit($hq, Organization::TYPE_CLINIC, 'Ambulanta 1');
            $c2 = $this->makeUnit($hq, Organization::TYPE_CLINIC, 'Ambulanta 2');
            $out = $this->makeOrg('Tuđa ambulanta');
            $c2->forceFill(['city' => 'Tuzla'])->save();
            $this->animalWithChip($c2, self::CHIP, 'Tajni Pas');
            $this->animalWithChip($out, self::CHIP, 'Pas Izvan');

            return [$hq, $c1, $c2, $out];
        });
        $this->actAsAppRole();
        $this->setDbContext($clinic1->id);

        $warnings = app(MicrochipLookup::class)->duplicateWarnings($clinic1, self::CHIP);
        $this->assertSame(0, $warnings['in_practice']);
        $this->assertSame([['name' => 'Ambulanta 2', 'type' => 'clinic', 'city' => 'Tuzla']], $warnings['in_group']);
        $dump = json_encode($warnings);
        foreach (['Tajni Pas', 'Pas Izvan', 'Tuđa ambulanta', 'example.test'] as $secret) {
            $this->assertStringNotContainsString($secret, (string) $dump);
        }

        // headquarters sees its units too; the unit that owns the chip is not told about itself
        $this->assertCount(1, app(MicrochipLookup::class)->inGroup($hq, self::CHIP));
        $this->assertSame([], app(MicrochipLookup::class)->inGroup($clinic2, self::CHIP));
    }

    #[Test]
    public function aDuplicateChipIsAWarningNotABlockAndTheSameChipCanBeSaved(): void
    {
        $org = $this->makeOrg('Duplikat');
        $this->animalWithChip($org, self::CHIP, 'Prvi');
        $second = $this->animalWithChip($org, self::CHIP, 'Drugi');

        $this->assertSame(self::CHIP, $second->refresh()->microchip);
        $this->assertSame(2, Animal::query()->withoutGlobalScopes()->where('organization_id', $org->id)->where('microchip', self::CHIP)->count());
        $this->assertTrue(app(AnimalChartService::class)->microchipInUse(self::CHIP));
        $this->assertSame(0, DB::table('pg_constraint')->where('conname', 'animals_microchip_unique')->count(), 'no global unique constraint: it would leak other practices and block legitimate registrations');
    }

    #[Test]
    public function thePublicFoundPetLookupAnswersOnlyForAnActiveLostReportWithAnAllowList(): void
    {
        $org = $this->makeOrg('Javni lookup');
        $owner = $this->makeOwner($org, 'vlasnik-javno@example.test', 'Marko');
        $animal = $this->makeAnimal($org, $owner, 'Reks');
        $animal->forceFill(['microchip' => self::CHIP, 'color' => 'smeđa'])->save();
        $registered = $this->makeAnimal($org, $owner, 'Nije izgubljen');
        $registered->forceFill(['microchip' => '977200000099999'])->save();
        $org->forceFill(['phone' => '+38733111222'])->save();

        LostPetReport::forceCreate(['organization_id' => $org->id, 'owner_id' => $owner->id, 'animal_id' => $animal->id, 'public_id' => (string) Str::uuid(), 'status' => 'active', 'last_seen_area' => 'Grbavica', 'show_animal_name' => false]);

        $res = $this->postJson('/api/public/lost-pets/lookup', ['microchip' => '977 200 000 012345'])->assertOk();
        $this->assertSame('smeđa', $res->json('data.0.pet.color'));
        $this->assertSame('+38733111222', $res->json('data.0.contact.phone'));
        $raw = $res->getContent();
        foreach (['Reks', 'Marko', 'vlasnik-javno@example.test', '977200000012345', 'Ulica 1', '1234567890123', 'owner', 'latitude'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, (string) $raw, "javni odgovor ne smije sadržavati {$forbidden}");
        }
        $res->assertHeader('Cache-Control');

        // a registered animal that is NOT lost looks exactly like an unknown chip: no registry oracle
        $unknown = $this->postJson('/api/public/lost-pets/lookup', ['microchip' => '977200000000000'])->assertNotFound();
        $notLost = $this->postJson('/api/public/lost-pets/lookup', ['microchip' => '977200000099999'])->assertNotFound();
        $this->assertSame($unknown->getContent(), $notLost->getContent());

        // invalid format and missing value are validation errors; the chip is never accepted in the URL
        $this->postJson('/api/public/lost-pets/lookup', ['microchip' => '123'])->assertStatus(422);
        $this->postJson('/api/public/lost-pets/lookup', [])->assertStatus(422);

        // a resolved report no longer answers
        LostPetReport::withoutGlobalScopes()->where('animal_id', $animal->id)->update(['status' => 'found']);
        $this->postJson('/api/public/lost-pets/lookup', ['microchip' => self::CHIP])->assertNotFound();

        // the lookup is audited by count only, never by chip
        $rows = DB::table('audit_logs')->where('event_type', 'lost_pet.chip_lookup')->get();
        $this->assertGreaterThanOrEqual(3, $rows->count());
        foreach ($rows as $row) {
            $this->assertStringNotContainsString('9772', (string) $row->metadata);
        }
    }

    #[Test]
    public function theChipLookupIsThrottled(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/public/lost-pets/lookup', ['microchip' => '977200000000000'])->assertNotFound();
        }
        $this->postJson('/api/public/lost-pets/lookup', ['microchip' => '977200000000000'])->assertStatus(429);
    }
}
