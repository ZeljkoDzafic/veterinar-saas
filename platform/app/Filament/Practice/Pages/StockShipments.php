<?php

namespace App\Filament\Practice\Pages;

use App\Domain\Groups\OrganizationGroupService;
use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Inventory\Exceptions\StockTransferException;
use App\Domain\Inventory\InterOrganizationTransferService;
use App\Domain\Inventory\WarehouseStockService;
use App\Filament\Support\HidesWarehouseNavigation;
use App\Models\InventoryItem;
use App\Models\Organization;
use App\Models\StockTransfer;
use App\Models\Warehouse;
use App\Support\Authorization\PanelAccess;
use App\Support\Tenancy\TenantContext;
use Filament\Actions\Action as PageAction;
use Filament\Forms;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * TG-09: otprema zalihe drugoj organizaciji iste grupacije i potvrda prijema. Lista pokazuje i
 * ulazne i izlazne otpreme tekuće organizacije (RLS dozvoljava samo pošiljaoca i primaoca).
 */
class StockShipments extends Page implements HasTable
{
    use HidesWarehouseNavigation;
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationGroup = 'Naplata i inventar';

    protected static ?int $navigationSort = 7;

    protected static string $view = 'filament.practice.pages.stock-shipments';

    protected static ?string $slug = 'stock-shipments';

    protected static function visibleToWarehouseRole(): bool
    {
        return true;
    }

    public static function getNavigationLabel(): string
    {
        return __('inventory.interorg.nav');
    }

    public function getTitle(): string
    {
        return __('inventory.interorg.title');
    }

    public static function canAccess(): bool
    {
        if (! PanelAccess::allows('warehouse.transfer')) {
            return false;
        }
        $org = app(TenantContext::class)->getTenant();

        return $org instanceof Organization && app(OrganizationGroupService::class)->peers($org) !== [];
    }

    private function organizationId(): int
    {
        return (int) app(TenantContext::class)->getTenantId();
    }

    /** @return array<int, string> */
    private function peerOptions(): array
    {
        $org = app(TenantContext::class)->getTenant();

        return $org instanceof Organization ? collect(app(OrganizationGroupService::class)->peers($org))->pluck('name', 'id')->all() : [];
    }

    /** @return array<int|string, string> */
    private function warehouseOptions(): array
    {
        return Warehouse::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all();
    }

    protected function getHeaderActions(): array
    {
        return [
            PageAction::make('ship')
                ->label(__('inventory.interorg.ship'))
                ->icon('heroicon-o-paper-airplane')
                ->modalSubmitActionLabel(__('inventory.interorg.ship'))
                ->form([
                    Forms\Components\Select::make('receiver_id')->label(__('inventory.interorg.receiver'))
                        ->options(fn () => $this->peerOptions())->required(),
                    Forms\Components\Select::make('source_warehouse_id')->label(__('inventory.transfer.from'))
                        ->options(fn () => $this->warehouseOptions())->required()->live(),
                    Forms\Components\Repeater::make('items')->label(__('inventory.interorg.lines'))->minItems(1)->required()->schema([
                        Forms\Components\Select::make('item_id')->label(__('inventory.transfer.item'))
                            ->options(fn () => InventoryItem::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()->required()->live(),
                        Forms\Components\Select::make('batch_id')->label(__('inventory.transfer.batch'))
                            ->helperText(__('inventory.transfer.batch_help'))
                            ->options(fn (Get $get) => $this->batchOptions($get('item_id'), $get('../../source_warehouse_id'))),
                        Forms\Components\TextInput::make('quantity')->label(__('inventory.transfer.quantity'))->numeric()->minValue(0.001)->required(),
                    ])->columns(3),
                    Forms\Components\Textarea::make('note')->label(__('inventory.interorg.note'))->maxLength(500),
                ])
                ->action(function (array $data): void {
                    $this->run(fn () => app(InterOrganizationTransferService::class)->ship(
                        Auth::user(), $data['receiver_id'], $data['source_warehouse_id'], $data['items'], $data['note'] ?? null,
                    ), 'inventory.interorg.shipped');
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => StockTransfer::query()->orderByDesc('shipped_at'))
            ->columns([
                Tables\Columns\TextColumn::make('shipped_at')->label(__('inventory.interorg.shipped_at'))->dateTime('d.m.Y H:i'),
                Tables\Columns\TextColumn::make('direction')->label(__('inventory.interorg.direction'))
                    ->state(fn (StockTransfer $r) => __('inventory.interorg.'.((int) $r->organization_id === $this->organizationId() ? 'outgoing' : 'incoming'))),
                Tables\Columns\TextColumn::make('counterparty')->label(__('inventory.interorg.counterparty'))
                    ->state(fn (StockTransfer $r) => $this->counterparty($r)),
                Tables\Columns\TextColumn::make('lines_summary')->label(__('inventory.interorg.lines'))
                    ->state(fn (StockTransfer $r) => collect($r->lines)->map(fn ($l) => "{$l['item_name']} ({$l['batch_number']}) × {$l['quantity']} {$l['unit']}")->implode('; '))
                    ->wrap(),
                Tables\Columns\TextColumn::make('status')->label(__('inventory.interorg.status'))->badge()
                    ->formatStateUsing(fn (string $state) => __('inventory.interorg.statuses.'.$state)),
            ])
            ->actions([
                Tables\Actions\Action::make('receive')->label(__('inventory.interorg.receive'))->icon('heroicon-o-inbox-arrow-down')
                    ->visible(fn (StockTransfer $r) => $this->isIncoming($r) && $r->status === StockTransfer::SHIPPED)
                    ->form(fn (StockTransfer $r) => [
                        Forms\Components\Select::make('warehouse_id')->label(__('inventory.interorg.destination'))
                            ->options(fn () => $this->warehouseOptions())->required(),
                        ...collect($r->lines)->map(fn ($l, $i) => Forms\Components\TextInput::make("received.$i")
                            ->label("{$l['item_name']} ({$l['batch_number']}), ".__('inventory.interorg.shipped_qty').": {$l['quantity']} {$l['unit']}")
                            ->numeric()->minValue(0)->maxValue((float) $l['quantity'])->default($l['quantity'])->required())->all(),
                        Forms\Components\Textarea::make('note')->label(__('inventory.interorg.receipt_note'))->maxLength(500),
                    ])
                    ->action(fn (StockTransfer $r, array $data) => $this->run(fn () => app(InterOrganizationTransferService::class)->receive(
                        Auth::user(), $r->id, $data['warehouse_id'], array_map('floatval', $data['received']), $data['note'] ?? null,
                    ), 'inventory.interorg.received')),
                Tables\Actions\Action::make('reject')->label(__('inventory.interorg.reject'))->icon('heroicon-o-x-circle')->color('danger')
                    ->visible(fn (StockTransfer $r) => $this->isIncoming($r) && $r->status === StockTransfer::SHIPPED)
                    ->form([Forms\Components\Textarea::make('reason')->label(__('inventory.interorg.reject_reason'))->required()->maxLength(500)])
                    ->action(fn (StockTransfer $r, array $data) => $this->run(fn () => app(InterOrganizationTransferService::class)->reject(Auth::user(), $r->id, $data['reason']), 'inventory.interorg.rejected')),
                Tables\Actions\Action::make('cancel')->label(__('inventory.interorg.cancel'))->icon('heroicon-o-arrow-uturn-left')->requiresConfirmation()
                    ->visible(fn (StockTransfer $r) => ! $this->isIncoming($r) && $r->status === StockTransfer::SHIPPED)
                    ->action(fn (StockTransfer $r) => $this->run(fn () => app(InterOrganizationTransferService::class)->cancel(Auth::user(), $r->id), 'inventory.interorg.cancelled')),
                Tables\Actions\Action::make('take_back')->label(__('inventory.interorg.take_back'))->icon('heroicon-o-arrow-uturn-left')->requiresConfirmation()
                    ->visible(fn (StockTransfer $r) => ! $this->isIncoming($r) && $r->status === StockTransfer::REJECTED)
                    ->action(fn (StockTransfer $r) => $this->run(fn () => app(InterOrganizationTransferService::class)->takeBack(Auth::user(), $r->id), 'inventory.interorg.returned')),
            ])
            ->emptyStateHeading(__('inventory.interorg.empty'));
    }

    private function isIncoming(StockTransfer $r): bool
    {
        return (int) $r->receiver_organization_id === $this->organizationId();
    }

    private function counterparty(StockTransfer $r): string
    {
        $id = $this->isIncoming($r) ? (int) $r->organization_id : (int) $r->receiver_organization_id;

        return $this->peerOptions()[$id] ?? '#'.$id;
    }

    private function run(callable $operation, string $successKey): void
    {
        try {
            $operation();
        } catch (StockTransferException|InsufficientStockException|\InvalidArgumentException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return;
        }
        Notification::make()->success()->title(__($successKey))->send();
    }

    /** @return array<int|string, string> */
    private function batchOptions(mixed $itemId, mixed $warehouseId): array
    {
        $source = $itemId && $warehouseId ? Warehouse::query()->find($warehouseId) : null;
        if ($source === null) {
            return [];
        }

        return app(WarehouseStockService::class)
            ->transferableBatches($this->organizationId(), $itemId, $source)->get()
            ->mapWithKeys(fn ($b) => [$b->id => "{$b->batch_number} ({$b->quantity_remaining}".($b->expiry_date ? ', '.$b->expiry_date->format('d.m.Y') : '').')'])
            ->all();
    }
}
