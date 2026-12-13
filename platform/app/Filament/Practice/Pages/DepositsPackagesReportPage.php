<?php

namespace App\Filament\Practice\Pages;

use App\Domain\Billing\DepositsPackagesReport;
use App\Filament\Support\DepositsPackagesAccess;
use App\Support\Audit\AuditLogger;
use App\Support\Authorization\PanelAccess;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Pages\Page;

/** E-02: izvještaj o depozitima i paketima (samo uz uključenu funkciju i pravo naplate), sa CSV izvozom. */
class DepositsPackagesReportPage extends Page
{
    use DepositsPackagesAccess;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static string|\UnitEnum|null $navigationGroup = 'Naplata i inventar';

    protected static ?int $navigationSort = 32;

    protected string $view = 'filament.practice.pages.deposits-packages-report';

    protected static ?string $slug = 'deposits-packages-report';

    public ?string $from = null;

    public ?string $to = null;

    public static function canAccess(): bool
    {
        return static::canViewAny();
    }

    public static function getNavigationLabel(): string
    {
        return __('deposits.report.nav');
    }

    public function getTitle(): string
    {
        return __('deposits.report.title');
    }

    public function mount(): void
    {
        $this->from = now()->subDays(30)->toDateString();
        $this->to = now()->toDateString();
    }

    private function range(): array
    {
        return [
            filled($this->from) ? CarbonImmutable::parse($this->from)->startOfDay() : CarbonImmutable::now()->subDays(30)->startOfDay(),
            filled($this->to) ? CarbonImmutable::parse($this->to)->endOfDay() : CarbonImmutable::now()->endOfDay(),
        ];
    }

    /** @return array<string, mixed> */
    public function summary(): array
    {
        [$from, $to] = $this->range();

        return app(DepositsPackagesReport::class)->summary($from, $to);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('csv')->label(__('deposits.report.csv'))->icon('heroicon-o-arrow-down-tray')->action(function () {
                abort_unless(static::canAccess(), 403);
                [$from, $to] = $this->range();
                $rows = app(DepositsPackagesReport::class)->csvRows($from, $to);
                app(AuditLogger::class)->record('billing.deposits_packages_report_exported', null, ['format' => 'csv', 'rows' => count($rows)]);

                return response()->streamDownload(function () use ($rows): void {
                    $out = fopen('php://output', 'w');
                    fputcsv($out, ['section', 'status', 'currency', 'count', 'amount']);
                    foreach ($rows as $row) {
                        fputcsv($out, array_values($row));
                    }
                    fclose($out);
                }, 'depoziti-paketi.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
            }),
        ];
    }
}
