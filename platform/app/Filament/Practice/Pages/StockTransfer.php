<?php

namespace App\Filament\Practice\Pages;

use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Inventory\WarehouseStockService;
use App\Filament\Support\HidesWarehouseNavigation;
use App\Models\InventoryItem;
use App\Models\Warehouse;
use App\Support\Authorization\PanelAccess;
use App\Support\Tenancy\TenantContext;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/** Prenos zalihe izmedju skladista organizacije; serija i rok trajanja se prenose sa zalihom. */
class StockTransfer extends Page implements HasForms
{
    use HidesWarehouseNavigation;
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static ?string $navigationGroup = 'Naplata i inventar';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.practice.pages.stock-transfer';

    protected static ?string $slug = 'stock-transfer';

    /** @var array<string, mixed> */
    public ?array $data = [];

    protected static function visibleToWarehouseRole(): bool
    {
        return true;
    }

    public static function getNavigationLabel(): string
    {
        return __('inventory.transfer.nav');
    }

    public function getTitle(): string
    {
        return __('inventory.transfer.title');
    }

    public static function canAccess(): bool
    {
        return PanelAccess::allows('warehouse.transfer');
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Forms\Form $form): Forms\Form
    {
        return $form->statePath('data')->schema([
            Forms\Components\Select::make('item_id')->label(__('inventory.transfer.item'))
                ->options(fn () => InventoryItem::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                ->searchable()->required()->live(),
            Forms\Components\Select::make('source_warehouse_id')->label(__('inventory.transfer.from'))
                ->options(fn () => $this->warehouseOptions())->required()->live(),
            Forms\Components\Select::make('destination_warehouse_id')->label(__('inventory.transfer.to'))
                ->options(fn () => $this->warehouseOptions())->required()->different('source_warehouse_id'),
            Forms\Components\Select::make('batch_id')->label(__('inventory.transfer.batch'))
                ->helperText(__('inventory.transfer.batch_help'))
                ->options(fn (Get $get) => $this->batchOptions($get('item_id'), $get('source_warehouse_id'))),
            Forms\Components\TextInput::make('quantity')->label(__('inventory.transfer.quantity'))->numeric()->minValue(0.001)->required(),
            Forms\Components\Textarea::make('reason')->label(__('inventory.transfer.reason'))->maxLength(500),
        ])->columns(2);
    }

    public function transfer(): void
    {
        abort_unless(PanelAccess::allows('warehouse.transfer'), 403);

        $state = $this->form->getState();
        $organizationId = app(TenantContext::class)->getTenantId();

        try {
            app(WarehouseStockService::class)->transfer(
                $organizationId,
                $state['item_id'],
                $state['source_warehouse_id'],
                $state['destination_warehouse_id'],
                (float) $state['quantity'],
                $state['batch_id'] ?: null,
                $state['reason'] ?: null,
            );
        } catch (InsufficientStockException|\InvalidArgumentException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return;
        }

        Notification::make()->success()->title(__('inventory.transfer.done'))->send();
        $this->form->fill();
    }

    /** @return array<int|string, string> */
    private function warehouseOptions(): array
    {
        return Warehouse::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all();
    }

    /** @return array<int|string, string> */
    private function batchOptions(mixed $itemId, mixed $warehouseId): array
    {
        if (! $itemId || ! $warehouseId) {
            return [];
        }
        $source = Warehouse::query()->find($warehouseId);
        if ($source === null) {
            return [];
        }

        return app(WarehouseStockService::class)
            ->transferableBatches(app(TenantContext::class)->getTenantId(), $itemId, $source)
            ->get()
            ->mapWithKeys(fn ($b) => [$b->id => "{$b->batch_number} ({$b->quantity_remaining}".($b->expiry_date ? ', '.$b->expiry_date->format('d.m.Y') : '').')'])
            ->all();
    }
}
