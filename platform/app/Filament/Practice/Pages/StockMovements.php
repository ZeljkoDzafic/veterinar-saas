<?php

namespace App\Filament\Practice\Pages;

use App\Domain\Inventory\StockMovementReport;
use App\Filament\Support\HidesWarehouseNavigation;
use App\Models\InventoryItem;
use App\Models\Warehouse;
use App\Support\Audit\AuditLogger;
use App\Support\Authorization\PanelAccess;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

/** Izvještaj kretanja zalihe (po skladištu, artiklu i periodu) sa PDF izvozom. */
class StockMovements extends Page
{
    use HidesWarehouseNavigation;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string | \UnitEnum | null $navigationGroup = 'Naplata i inventar';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.practice.pages.stock-movements';

    protected static ?string $slug = 'stock-movements';

    public ?string $from = null;

    public ?string $to = null;

    public ?string $warehouseId = null;

    public ?string $itemId = null;

    public ?string $type = null;

    protected static function visibleToWarehouseRole(): bool
    {
        return true;
    }

    public static function getNavigationLabel(): string
    {
        return __('reports.stock.nav');
    }

    public function getTitle(): string
    {
        return __('reports.stock.title');
    }

    public static function canAccess(): bool
    {
        return PanelAccess::allows('inventory.view');
    }

    public function mount(): void
    {
        $this->from = now()->subDays(30)->toDateString();
        $this->to = now()->toDateString();
    }

    /** @return array<string, mixed> */
    private function filters(): array
    {
        return [
            'from' => filled($this->from) ? CarbonImmutable::parse($this->from)->startOfDay() : null,
            'to' => filled($this->to) ? CarbonImmutable::parse($this->to)->endOfDay() : null,
            'warehouse_id' => $this->warehouseId ?: null,
            'item_id' => $this->itemId ?: null,
            'type' => $this->type ?: null,
        ];
    }

    /** @return Collection<int, array<string, mixed>> */
    public function rows(): Collection
    {
        return app(StockMovementReport::class)->rows($this->filters());
    }

    /** @return array<int|string, string> */
    public function warehouses(): array
    {
        return Warehouse::query()->orderBy('name')->pluck('name', 'id')->all();
    }

    /** @return array<int|string, string> */
    public function items(): array
    {
        return InventoryItem::query()->orderBy('name')->pluck('name', 'id')->all();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pdf')
                ->label(__('reports.stock.download'))
                ->icon('heroicon-o-arrow-down-tray')
                ->action(function () {
                    abort_unless(PanelAccess::allows('inventory.view'), 403);

                    $organization = app(TenantContext::class)->getTenant();
                    abort_if($organization === null, 404);

                    $content = app(StockMovementReport::class)->render($organization, $this->filters());
                    app(AuditLogger::class)->record('inventory.movements_pdf_exported', $organization, ['format' => 'pdf'], entityId: $organization->getKey(), entityType: 'organizations');

                    return response()->streamDownload(fn () => print ($content), 'kretanje-zalihe.pdf', ['Content-Type' => 'application/pdf']);
                }),
        ];
    }
}
