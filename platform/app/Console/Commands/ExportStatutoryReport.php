<?php

namespace App\Console\Commands;

use App\Domain\Reporting\Statutory\StatutoryReportBuilder;
use App\Domain\Reporting\Statutory\StatutoryTemplateRegistry;
use App\Models\Organization;
use App\Support\Privacy\OrganizationRunner;
use App\Support\Privacy\PrivacyAudit;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Izvoz agregata po šablonu u CSV (stdout). Nepotvrđeni šabloni nose upozorenje u prvom redu i ne
 * smiju se predati instituciji. Audit bilježi samo šablon i period, bez sadržaja.
 */
class ExportStatutoryReport extends Command
{
    protected $signature = 'reports:statutory {template : Ključ šablona (config/statutory_reports.php)} {organization : ID ambulante} {--from=} {--to=}';

    protected $description = 'Izvoz agregiranog izvještaja po šablonu (CSV). NEPOTVRĐENI šabloni su označeni.';

    public function handle(StatutoryTemplateRegistry $registry, StatutoryReportBuilder $builder, OrganizationRunner $runner, PrivacyAudit $audit): int
    {
        $template = $registry->find((string) $this->argument('template'));

        if ($template === null) {
            $this->error('Nepoznat šablon. Dostupni: '.implode(', ', array_keys($registry->all())));

            return self::FAILURE;
        }

        $organizationId = (int) $this->argument('organization');
        $from = CarbonImmutable::parse((string) ($this->option('from') ?: now()->startOfYear()->toDateString()))->startOfDay();
        $to = CarbonImmutable::parse((string) ($this->option('to') ?: now()->toDateString()))->endOfDay();

        if (! $runner->organizationIsActive($organizationId)) {
            $this->error('Ambulanta ne postoji ili nije aktivna.');

            return self::FAILURE;
        }

        $csv = $runner->run($organizationId, function () use ($builder, $template, $organizationId, $from, $to, $audit): string {
            $table = $builder->build($template, $organizationId, $from, $to);
            $headers = array_map(fn (string $c): string => (string) __('statutory.col_'.$c), $table['columns']);

            $organization = new Organization;
            $organization->forceFill(['id' => $organizationId]);
            $audit->record($organizationId, 'statutory_report.exported', $organization, [
                'template' => $template->key,
                'official' => $table['official'],
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'rows' => count($table['rows']),
            ]);

            return $builder->toCsv($table, $headers, (string) __('statutory.unconfirmed_notice'));
        });

        $this->line($csv);

        return self::SUCCESS;
    }
}
