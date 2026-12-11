<?php

namespace App\Domain\Reporting\Statutory;

use App\Models\Animal;
use App\Models\Appointment;
use App\Models\Vaccination;
use App\Support\Tenancy\TenantScope;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/**
 * Gradi tabelu izvještaja iz šablona i AGREGATA jedne ambulante (mora se pozvati u njenom
 * kontekstu, `OrganizationRunner::run`). Nikad ne čita pojedinačni karton: samo brojevi, bez
 * imena vlasnika ni životinja. Za šablone koji nisu `confirmed` izvoz nosi upozorenje
 * NEPOTVRĐENO u prvom redu (CSV).
 *
 * @phpstan-type Table array{template: StatutoryTemplate, columns: list<string>, rows: list<list<string>>, official: bool}
 */
final class StatutoryReportBuilder
{
    /** @return Table */
    public function build(StatutoryTemplate $template, int $organizationId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = match ($template->kind) {
            'scalar' => $this->scalar($template, $organizationId, $from, $to),
            'vaccinations' => $this->vaccinations($template, $organizationId, $from, $to),
            'species' => $this->species($template, $organizationId, $from, $to),
            default => [],
        };

        $columns = $template->kind === 'scalar' ? ['metric', 'value'] : $template->columns;

        return ['template' => $template, 'columns' => $columns, 'rows' => $rows, 'official' => $template->isOfficial()];
    }

    /**
     * CSV (UTF-8 BOM, ';'). Naslovi kolona dolaze od pozivaoca (lokalizovani).
     *
     * @param  Table  $table
     * @param  list<string>  $headers
     */
    public function toCsv(array $table, array $headers, string $unconfirmedNotice): string
    {
        $out = fopen('php://temp', 'w+');

        if ($out === false) {
            return '';
        }

        fwrite($out, "\xEF\xBB\xBF");

        if (! $table['official']) {
            fputcsv($out, [$unconfirmedNotice], ';', '"', '');
        }

        fputcsv($out, $headers, ';', '"', '');

        foreach ($table['rows'] as $row) {
            fputcsv($out, $row, ';', '"', '');
        }

        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);

        return $csv;
    }

    /** @return list<list<string>> */
    private function scalar(StatutoryTemplate $template, int $org, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $appointments = fn () => Appointment::query()->withoutGlobalScope(TenantScope::class)
            ->where('organization_id', $org)->whereBetween('starts_at', [$from, $to]);

        $values = [
            'completed_visits' => $appointments()->where('status', 'completed')->count(),
            'no_shows' => $appointments()->where('status', 'no_show')->count(),
            'cancelled' => $appointments()->where('status', 'cancelled')->count(),
            'cancelled_justified' => $appointments()->where('status', 'cancelled_justified')->count(),
            'cancelled_by_vet' => $appointments()->where('status', 'cancelled_by_vet')->count(),
            'slot_exceeded' => $appointments()->where('status', 'slot_exceeded')->count(),
            'new_animals' => Animal::query()->withoutGlobalScope(TenantScope::class)
                ->where('organization_id', $org)->whereBetween('created_at', [$from, $to])->count(),
        ];

        return array_map(fn (string $metric): array => [$metric, (string) ($values[$metric] ?? 0)], $template->columns);
    }

    /** @return list<list<string>> */
    private function vaccinations(StatutoryTemplate $template, int $org, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $data = Vaccination::query()->withoutGlobalScope(TenantScope::class)
            ->join('vaccines', 'vaccines.id', '=', 'vaccinations.vaccine_id')
            ->where('vaccinations.organization_id', $org)
            ->whereBetween('vaccinations.administered_at', [$from, $to])
            ->groupBy('vaccines.name')
            ->orderBy('vaccines.name')
            ->select('vaccines.name as vaccine', DB::raw('count(*) as count'), DB::raw('count(distinct vaccinations.animal_id) as animals'))
            ->get();

        return $this->project($template, $data->map(fn ($r) => ['vaccine' => (string) $r->vaccine, 'count' => (int) $r->count, 'animals' => (int) $r->animals])->all());
    }

    /** @return list<list<string>> */
    private function species(StatutoryTemplate $template, int $org, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $data = Animal::query()->withoutGlobalScope(TenantScope::class)
            ->join('species', 'species.id', '=', 'animals.species_id')
            ->where('animals.organization_id', $org)
            ->groupBy('species.code')
            ->orderBy('species.code')
            ->select('species.code as species', DB::raw('count(*) as animals'))
            ->get();

        $visits = Appointment::query()->withoutGlobalScope(TenantScope::class)
            ->join('animals', 'animals.id', '=', 'appointments.animal_id')
            ->join('species', 'species.id', '=', 'animals.species_id')
            ->where('appointments.organization_id', $org)->where('appointments.status', 'completed')
            ->whereBetween('appointments.starts_at', [$from, $to])
            ->groupBy('species.code')
            ->select('species.code as species', DB::raw('count(*) as visits'))
            ->pluck('visits', 'species');

        return $this->project($template, $data->map(fn ($r) => ['species' => (string) $r->species, 'animals' => (int) $r->animals, 'visits' => (int) ($visits[$r->species] ?? 0)])->all());
    }

    /**
     * @param  list<array<string, string|int>>  $records
     * @return list<list<string>>
     */
    private function project(StatutoryTemplate $template, array $records): array
    {
        return array_map(fn (array $r): array => array_map(fn (string $c): string => (string) ($r[$c] ?? ''), $template->columns), $records);
    }

    /**
     * XLSX (OpenSpout), the same content as the CSV: the UNCONFIRMED notice first for templates that
     * are not official, then headers and rows. Only StringCell (never Cell::fromValue, which turns a
     * value starting with "=" into a formula): no formula injection in Excel.
     *
     * @param  Table  $table
     * @param  list<string>  $headers
     */
    public function toXlsx(array $table, array $headers, string $unconfirmedNotice): string
    {
        $path = tempnam(sys_get_temp_dir(), 'mvxlsx');
        if ($path === false) {
            return '';
        }

        try {
            $writer = new XlsxWriter;
            $writer->openToFile($path);
            if (! $table['official']) {
                $writer->addRow(new Row([new StringCell($unconfirmedNotice, null)]));
            }
            $writer->addRow(new Row(array_map(static fn (string $v): Cell => new StringCell($v, null), $headers)));
            foreach ($table['rows'] as $row) {
                $writer->addRow(new Row(array_map(static fn (string $v): Cell => new StringCell($v, null), $row)));
            }
            $writer->close();

            return (string) file_get_contents($path);
        } finally {
            @unlink($path);
        }
    }
}
