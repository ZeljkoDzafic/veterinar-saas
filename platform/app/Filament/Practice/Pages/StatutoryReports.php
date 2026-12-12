<?php

namespace App\Filament\Practice\Pages;

use App\Domain\Reporting\Statutory\StatutoryReportBuilder;
use App\Domain\Reporting\Statutory\StatutoryTemplate;
use App\Domain\Reporting\Statutory\StatutoryTemplateRegistry;
use App\Filament\Support\HidesWarehouseNavigation;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Livewire\Attributes\Url;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * PD-06: statutory/statistical forms by configurable template. NEPOTVRĐENO: no official veterinary
 * form was supplied, so a template that is not `confirmed` is always shown and exported with the
 * warning and must not be handed to an institution. Aggregates only (no owner or animal names);
 * every export is audited with template and period, never content.
 */
class StatutoryReports extends Page
{
    use HidesWarehouseNavigation;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static string | \UnitEnum | null $navigationGroup = 'Dokumenti i komunikacija';

    protected static ?int $navigationSort = 91;

    protected string $view = 'filament.practice.pages.statutory-reports';

    protected static ?string $slug = 'obrasci';

    #[Url]
    public string $template = 'internal-summary';

    #[Url]
    public string $period = 'this_month';

    public static function getNavigationLabel(): string
    {
        return __('statutory.nav');
    }

    public function getTitle(): string
    {
        return __('statutory.nav');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();
        $organizationId = app(TenantContext::class)->getTenantId();
        if (! $user instanceof User || $organizationId === null) {
            return false;
        }

        return collect(['org_admin', 'veterinarian'])->contains(fn (string $r) => $user->hasRoleInOrganization($r, (int) $organizationId));
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} [from, to) */
    public function range(): array
    {
        $now = CarbonImmutable::now((string) config('app.display_timezone'));

        return match ($this->period) {
            'last_month' => [$now->subMonthNoOverflow()->startOfMonth(), $now->startOfMonth()],
            'this_year' => [$now->startOfYear(), $now->addYear()->startOfYear()],
            default => [$now->startOfMonth(), $now->addMonthNoOverflow()->startOfMonth()],
        };
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')->label(__('statutory.export_csv'))->icon('heroicon-o-arrow-down-tray')->action(fn (): StreamedResponse => $this->export('csv')),
            Action::make('exportXlsx')->label(__('statutory.export_xlsx'))->icon('heroicon-o-table-cells')->color('gray')->action(fn (): StreamedResponse => $this->export('xlsx')),
        ];
    }

    public function export(string $format): StreamedResponse
    {
        abort_unless(self::canAccess(), 403);
        $template = $this->currentTemplate();
        [$from, $to] = $this->range();
        $table = $this->table($template, $from, $to);
        $builder = app(StatutoryReportBuilder::class);
        $headers = array_map(fn (string $c): string => $this->columnLabel($c), $table['columns']);
        $notice = (string) __('statutory.unconfirmed_notice');
        $content = $format === 'xlsx' ? $builder->toXlsx($table, $headers, $notice) : $builder->toCsv($table, $headers, $notice);

        app(AuditLogger::class)->record('statutory_report.exported', null, [
            'template' => $template->key, 'official' => $table['official'], 'format' => $format,
            'from' => $from->toDateString(), 'to' => $to->subDay()->toDateString(), 'rows' => count($table['rows']),
        ], entityType: 'statutory_report');

        $type = $format === 'xlsx' ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'text/csv; charset=UTF-8';
        $name = sprintf('%s-%s-%s.%s', $template->key, $from->format('Y-m-d'), $to->subDay()->format('Y-m-d'), $format);

        return response()->streamDownload(function () use ($content): void {
            echo $content;
        }, $name, ['Content-Type' => $type]);
    }

    private function currentTemplate(): StatutoryTemplate
    {
        $registry = app(StatutoryTemplateRegistry::class);

        return $registry->find($this->template) ?? $registry->all()['internal-summary'];
    }

    private function columnLabel(string $key): string
    {
        $k = 'statutory.col_'.$key;
        $label = __($k);

        return $label === $k ? (string) __('statutory.metric_'.$key) : (string) $label;
    }

    /** @return array{template: StatutoryTemplate, columns: list<string>, rows: list<list<string>>, official: bool} */
    private function table(StatutoryTemplate $template, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $table = app(StatutoryReportBuilder::class)->build($template, (int) app(TenantContext::class)->getTenantId(), $from, $to);
        if ($template->kind === 'scalar') {
            $table['rows'] = array_map(fn (array $r): array => [(string) __('statutory.metric_'.$r[0]), $r[1]], $table['rows']);
        }

        return $table;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $template = $this->currentTemplate();
        [$from, $to] = $this->range();
        $table = $this->table($template, $from, $to);

        return [
            'templates' => app(StatutoryTemplateRegistry::class)->all(),
            'table' => $table,
            'columnLabels' => array_map(fn (string $c): string => $this->columnLabel($c), $table['columns']),
            'current' => $template,
            'from' => $from,
            'to' => $to->subDay(),
        ];
    }
}
