<?php

namespace Tests\Feature\Clinical;

use App\Domain\Clinical\AnimalChartService;
use App\Models\Organization;
use App\Models\Owner;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\PortFixtures;
use Tests\TestCase;

class AnimalChartTest extends TestCase
{
    use PortFixtures;
    use UsesRlsRole;

    private Organization $org;

    private Organization $other;

    private Owner $owner;

    private Owner $newOwner;

    private int $animalId;

    private int $otherAnimalId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = $this->makeOrg('Karton A');
        $this->other = $this->makeOrg('Karton B');
        $this->owner = $this->makeOwner($this->org, 'o1@example.test', 'Prvi');
        $this->newOwner = $this->makeOwner($this->org, 'o2@example.test', 'Drugi');
        $this->animalId = $this->makeAnimal($this->org, $this->owner, 'Reks')->id;
        $otherOwner = $this->makeOwner($this->other, 'ob@example.test', 'Tudji');
        $this->otherAnimalId = $this->makeAnimal($this->other, $otherOwner, 'Strani')->id;
        $this->actAsAppRole();
        $this->setDbContext($this->org->id);
    }

    #[Test]
    public function microchipIsAnIso15DigitNumber(): void
    {
        $this->assertSame('985112345678901', AnimalChartService::normalizeMicrochip('985 112-345678901'));
        $this->assertNull(AnimalChartService::normalizeMicrochip('12345'));
        $this->assertNull(AnimalChartService::normalizeMicrochip('98511234567890X'));
    }

    #[Test]
    public function weightHistoryKeepsTheLatestOnTheAnimalAndBackdatedEntriesDoNotOverwriteIt(): void
    {
        $svc = app(AnimalChartService::class);
        $animal = \App\Models\Animal::findOrFail($this->animalId);

        $svc->recordWeight($animal, 10.5, now()->subDays(10));
        $svc->recordWeight($animal, 11.2, now()->subDays(2));
        $svc->recordWeight($animal->refresh(), 9.0, now()->subDays(30)); // back-dated

        $this->assertSame('11.20', (string) $animal->refresh()->weight_kg);
        $this->assertSame(['9.00', '10.50', '11.20'], $svc->weightHistory($animal)->pluck('weight_kg')->map(fn ($w) => (string) $w)->all());
    }

    #[Test]
    public function allergiesAreListedBySeverityUntilResolved(): void
    {
        $svc = app(AnimalChartService::class);
        $animal = \App\Models\Animal::findOrFail($this->animalId);
        $svc->addAllergy($animal, 'Penicilin', 'Osip', 'mild');
        $severe = $svc->addAllergy($animal, 'Piletina', 'Anafilaksija', 'severe');

        $this->assertSame(['Piletina', 'Penicilin'], $svc->activeAllergies($animal)->pluck('allergen')->all());
        $svc->resolveAllergy($severe);
        $this->assertSame(['Penicilin'], $svc->activeAllergies($animal)->pluck('allergen')->all());
    }

    #[Test]
    public function ownershipMovesWithinThePracticeKeepsAnAuditTrailAndRefusesOtherPractices(): void
    {
        $svc = app(AnimalChartService::class);
        $animal = \App\Models\Animal::findOrFail($this->animalId);

        $svc->transferOwnership($animal, $this->newOwner, null, keepPreviousAsSecondary: true);

        $this->assertSame($this->newOwner->id, (int) $animal->refresh()->owner_id);
        $links = DB::table('owner_animal')->where('animal_id', $this->animalId)->pluck('is_primary', 'owner_id')->all();
        $this->assertTrue((bool) $links[$this->newOwner->id]);
        $this->assertFalse((bool) $links[$this->owner->id]);
        $this->assertSame(1, DB::table('audit_logs')->where('event_type', 'animal.ownership_transferred')->count());

        $foreign = $this->asOwner(fn () => Owner::withoutGlobalScopes()->where('organization_id', $this->other->id)->first());
        $this->expectException(\DomainException::class);
        $svc->transferOwnership($animal, $foreign);
    }

    #[Test]
    public function otherPracticesCannotSeeTheseRows(): void
    {
        $svc = app(AnimalChartService::class);
        $svc->addAllergy(\App\Models\Animal::findOrFail($this->animalId), 'Pelud');

        $this->setDbContext($this->other->id);
        $this->assertSame(0, DB::table('animal_allergies')->count());
        $this->assertSame(0, DB::table('animal_weights')->count());
    }
}
