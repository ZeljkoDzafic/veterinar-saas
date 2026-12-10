<?php

namespace Tests\Feature\Reporting;

use App\Domain\Reporting\Statutory\StatutoryReportBuilder;
use App\Domain\Reporting\Statutory\StatutoryTemplate;
use App\Domain\Reporting\Statutory\StatutoryTemplateRegistry;
use App\Domain\Reporting\Statutory\TemplateValidator;
use App\Models\AuditLog;
use App\Models\Vaccination;
use App\Models\Vaccine;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/**
 * Okvir statutornih izvještaja: registar šablona, validator, izvoz. NEPOTVRĐENO: nema izmišljenih
 * polja institucija.
 */
class StatutoryReportsTest extends TestCase
{
    use PortFixtures;

    private function template(array $override = []): StatutoryTemplate
    {
        $d = array_merge(['key' => 't', 'title' => 'x', 'jurisdiction' => null, 'status' => 'internal', 'kind' => 'scalar', 'source' => null, 'columns' => ['completed_visits']], $override);

        return new StatutoryTemplate($d['key'], $d['title'], $d['jurisdiction'], $d['status'], $d['kind'], $d['source'], $d['columns']);
    }

    #[Test]
    public function configuredTemplatesAreValidAndThePlaceholderIsNeverOfficial(): void
    {
        $registry = new StatutoryTemplateRegistry;
        $this->assertArrayHasKey('vet-evidence-placeholder', $registry->all());
        $this->assertFalse($registry->find('vet-evidence-placeholder')->isOfficial(), 'Bez zvanične specifikacije obrazac ne smije biti potvrđen.');

        foreach ($registry->all() as $template) {
            $this->assertSame([], (new TemplateValidator)->validate($template), $template->key);
        }
    }

    #[Test]
    public function validatorRejectsUnknownColumnsDuplicatesAndConfirmedWithoutSource(): void
    {
        $v = new TemplateValidator;

        $this->assertNotSame([], $v->validate($this->template(['columns' => ['izmisljeno_polje']])));
        $this->assertNotSame([], $v->validate($this->template(['columns' => ['no_shows', 'no_shows']])));
        $this->assertNotSame([], $v->validate($this->template(['columns' => []])));
        $this->assertNotSame([], $v->validate($this->template(['kind' => 'nope'])));
        $this->assertNotSame([], $v->validate($this->template(['status' => 'confirmed', 'source' => null])));
        $this->assertNotSame([], $v->validate($this->template(['status' => 'internal', 'jurisdiction' => 'BA'])));
        $this->assertSame([], $v->validate($this->template(['status' => 'confirmed', 'source' => 'Specifikacija v1 (primjer)', 'jurisdiction' => 'BA'])));
    }

    #[Test]
    public function builderCountsOnlyThePracticeAggregatesAndCsvMarksUnconfirmed(): void
    {
        $orgA = $this->makeOrg('A');
        $orgB = $this->makeOrg('B');
        $ownerA = $this->makeOwner($orgA, 'ana@example.test');
        $ownerB = $this->makeOwner($orgB, 'boris@example.test', 'Boris');
        $animalA = $this->makeAnimal($orgA, $ownerA, 'Reks');
        $animalB = $this->makeAnimal($orgB, $ownerB, 'Bela');
        $this->makeAppointment($orgA, $ownerA, $animalA, 'completed', now()->subDay());
        $this->makeAppointment($orgA, $ownerA, $animalA, 'no_show', now()->subDays(2));
        $this->makeAppointment($orgB, $ownerB, $animalB, 'completed', now()->subDay());
        $vet = $this->makeUser('vet@example.test');
        $vaccine = Vaccine::forceCreate(['code' => 'RAB', 'name' => 'Bijesnilo', 'route' => 'SC', 'is_core' => true]);
        foreach ([$orgA, $orgB] as $org) {
            Vaccination::forceCreate(['organization_id' => $org->id, 'animal_id' => ($org->is($orgA) ? $animalA : $animalB)->id, 'owner_id' => ($org->is($orgA) ? $ownerA : $ownerB)->id, 'vaccine_id' => $vaccine->id, 'administered_by' => $vet->id, 'route' => 'SC', 'administered_at' => now()->subDay()]);
        }

        $registry = new StatutoryTemplateRegistry;
        $builder = new StatutoryReportBuilder;
        $from = CarbonImmutable::now()->subMonth();
        $to = CarbonImmutable::now();

        $summary = $builder->build($registry->find('internal-summary'), $orgA->id, $from, $to);
        $this->assertSame([['completed_visits', '1'], ['new_animals', '1'], ['no_shows', '1'], ['cancelled', '0']], $summary['rows']);

        $vacc = $builder->build($registry->find('vaccinations-by-vaccine'), $orgA->id, $from, $to);
        $this->assertSame([['Bijesnilo', '1', '1']], $vacc['rows']);
        $this->assertStringNotContainsString('Reks', json_encode($vacc));

        $species = $builder->build($registry->find('animals-by-species'), $orgA->id, $from, $to);
        $this->assertSame([['CANINE', '1', '1']], $species['rows']);

        $placeholder = $builder->build($registry->find('vet-evidence-placeholder'), $orgA->id, $from, $to);
        $csv = $builder->toCsv($placeholder, ['a', 'b', 'c'], 'NEPOTVRĐENO');
        $this->assertStringContainsString('NEPOTVRĐENO', explode("\n", $csv)[0]);
        // Ni interni šablon nije službeni obrazac: nosi isto upozorenje. Bez upozorenja samo potvrđen šablon sa izvorom.
        $this->assertStringContainsString('NEPOTVRĐENO', $builder->toCsv($vacc, ['a', 'b', 'c'], 'NEPOTVRĐENO'));
        $confirmed = $this->template(['key' => 'c', 'kind' => 'vaccinations', 'status' => 'confirmed', 'source' => 'Spec v1 (primjer)', 'jurisdiction' => 'BA', 'columns' => ['vaccine', 'count', 'animals']]);
        $this->assertStringNotContainsString('NEPOTVRĐENO', $builder->toCsv($builder->build($confirmed, $orgA->id, $from, $to), ['a', 'b', 'c'], 'NEPOTVRĐENO'));
    }

    #[Test]
    public function exportCommandAuditsWithoutContentAndRejectsUnknownTemplates(): void
    {
        $org = $this->makeOrg('A');

        $this->artisan('reports:statutory', ['template' => 'nepoznat', 'organization' => $org->id])->assertFailed();
        $this->artisan('reports:statutory', ['template' => 'vet-evidence-placeholder', 'organization' => $org->id])
            ->expectsOutputToContain('NEPOTVRĐENO')->assertSuccessful();

        $audit = AuditLog::query()->where('event_type', 'statutory_report.exported')->firstOrFail();
        $this->assertFalse($audit->metadata['official']);
        $this->assertSame($org->id, $audit->organization_id);
        $this->assertSame(0, Artisan::call('reports:statutory', ['template' => 'internal-summary', 'organization' => $org->id]));
    }

    #[Test]
    public function everyLocaleHasTheStatutoryKeys(): void
    {
        $reference = array_keys(require lang_path('bs/statutory.php'));
        foreach (['sr', 'hr', 'sr-Cyrl', 'en'] as $locale) {
            $this->assertSame($reference, array_keys(require lang_path("{$locale}/statutory.php")), $locale);
        }
    }
}
