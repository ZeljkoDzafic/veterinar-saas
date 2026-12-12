<?php

namespace App\Filament\Practice\Resources;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Filament\Practice\Resources\InventoryItemResource\Pages\ListInventoryItems;
use App\Filament\Practice\Resources\InventoryItemResource\Pages\CreateInventoryItem;
use App\Filament\Practice\Resources\InventoryItemResource\Pages\ViewInventoryItem;
use App\Filament\Practice\Resources\InventoryItemResource\Pages\EditInventoryItem;
use App\Filament\Practice\Resources\InventoryItemResource\Pages;
use App\Filament\Support\TranslatedResource;
use App\Models\InventoryItem;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InventoryItemResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = InventoryItem::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-cube-transparent';

    protected static string | \UnitEnum | null $navigationGroup = 'Naplata i inventar';

    protected static ?int $navigationSort = 2;

    protected static function visibleToWarehouseRole(): bool
    {
        return true;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Osnovne informacije')
                ->schema([
                    TextInput::make('code')
                        ->label('Šifra/SKU')
                        ->maxLength(50)
                        ->unique(ignoreRecord: true),
                    TextInput::make('name')
                        ->label('Naziv')
                        ->required(),
                    KeyValue::make('name_localized')
                        ->label('Naziv (lokalizirano)')
                        ->keyLabel('Jezik')
                        ->valueLabel('Naziv'),
                    Select::make('type')
                        ->options([
                            'medication' => 'Lijek',
                            'vaccine' => 'Vakcina',
                            'consumable' => 'Potrošni materijal',
                            'controlled_substance' => 'Kontrolirana supstanca',
                            'diet' => 'Dijeta',
                            'other' => 'Ostalo',
                        ])
                        ->required(),
                    TextInput::make('manufacturer')
                        ->label('Proizvođač'),
                    TextInput::make('atc_vet_code')
                        ->label('ATCvet šifra'),
                ])->columns(2),

            Section::make('Sastav i oblik')
                ->schema([
                    TextInput::make('active_ingredient')
                        ->label('Aktivna supstanca'),
                    TextInput::make('concentration')
                        ->label('Koncentracija')
                        ->placeholder('npr. 50 mg/ml'),
                    TextInput::make('form')
                        ->label('Farmaceutski oblik')
                        ->placeholder('tableta, injekcija, sirup...'),
                    TextInput::make('pack_size')
                        ->label('Veličina pakiranja')
                        ->placeholder('npr. 10 x 1 ml'),
                ])->columns(2),

            Section::make('Indikacije i vrste')
                ->schema([
                    KeyValue::make('target_species')
                        ->label('Ciljne vrste')
                        ->keyLabel('Vrsta')
                        ->valueLabel('Dopušteno'),
                    KeyValue::make('indications')
                        ->label('Indikacije')
                        ->keyLabel('Stanje')
                        ->valueLabel('Opis'),
                    KeyValue::make('contraindications')
                        ->label('Kontraindikacije')
                        ->keyLabel('Stanje')
                        ->valueLabel('Opis'),
                    KeyValue::make('withdrawal_times')
                        ->label('Vremena odigravanja')
                        ->keyLabel('Tip')
                        ->valueLabel('Dana')
                        ->default(['meat_days' => 0, 'milk_days' => 0, 'eggs_days' => 0]),
                ])->columns(2),

            Section::make('Skladštenje i praćenje')
                ->schema([
                    Toggle::make('requires_cold_chain')
                        ->label('Zahtijeva hladni lanac')
                        ->default(false),
                    Toggle::make('is_controlled')
                        ->label('Kontrolirana supstanca')
                        ->default(false),
                    Select::make('controlled_schedule')
                        ->label('Raspored kontroliranih')
                        ->options([
                            'I' => 'I',
                            'II' => 'II',
                            'III' => 'III',
                            'IV' => 'IV',
                            'V' => 'V',
                        ])
                        ->visible(fn (Get $get) => $get('is_controlled')),
                    Toggle::make('requires_batch_tracking')
                        ->label('Praćenje batch-eva')
                        ->default(false),
                    Toggle::make('requires_expiry_tracking')
                        ->label('Praćenje isteka')
                        ->default(true),
                ])->columns(2),

            Section::make('Zalihe i cijene')
                ->schema([
                    TextInput::make('min_stock_level')
                        ->label('Minimalna zaliha')
                        ->numeric()
                        ->step(0.001)
                        ->default(0),
                    TextInput::make('reorder_level')
                        ->label('Razina narudžbe')
                        ->numeric()
                        ->step(0.001)
                        ->default(0),
                    TextInput::make('reorder_quantity')
                        ->label('Količina narudžbe')
                        ->numeric()
                        ->step(0.001)
                        ->default(0),
                    TextInput::make('default_unit')
                        ->label('Zadana jedinica')
                        ->default('kom'),
                    TextInput::make('purchase_price')
                        ->label('Nabavna cijena')
                        ->numeric()
                        ->step(0.0001)
                        ->prefix('BAM'),
                    TextInput::make('sale_price')
                        ->label('Prodajna cijena')
                        ->numeric()
                        ->step(0.01)
                        ->prefix('BAM'),
                    TextInput::make('vat_rate')
                        ->label('PDV %')
                        ->numeric()
                        ->step(0.01)
                        ->default(17.00),
                ])->columns(4),

            Section::make('Status')
                ->schema([
                    Toggle::make('is_active')
                        ->label('Aktivan')
                        ->default(true),
                ])->columns(1),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Šifra')
                    ->searchable()
                    ->badge()
                    ->color('gray'),
                TextColumn::make('name')
                    ->label('Naziv')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->limit(40),
                BadgeColumn::make('type')
                    ->colors([
                        'primary' => 'medication',
                        'success' => 'vaccine',
                        'info' => 'consumable',
                        'danger' => 'controlled_substance',
                        'warning' => 'diet',
                        'gray' => 'other',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'medication' => 'Lijek',
                        'vaccine' => 'Vakcina',
                        'consumable' => 'Potrošni',
                        'controlled_substance' => 'Kontrolirana',
                        'diet' => 'Dijeta',
                        'other' => 'Ostalo',
                        default => $state,
                    }),
                TextColumn::make('total_stock')
                    ->label('Ukupno na stanju')
                    ->getStateUsing(fn (InventoryItem $record) => $record->getTotalStock())
                    ->numeric(3)
                    ->suffix(fn (InventoryItem $record) => ' '.$record->default_unit)
                    ->color(fn (InventoryItem $record) => $record->isLowStock() ? 'danger' : ($record->needsReorder() ? 'warning' : 'success'))
                    ->sortable(),
                IconColumn::make('requires_cold_chain')
                    ->label('Hladni lanac')
                    ->boolean()
                    ->trueIcon('heroicon-o-cube-transparent')
                    ->trueColor('info'),
                IconColumn::make('is_controlled')
                    ->label('Kontrolirana')
                    ->boolean()
                    ->trueColor('danger'),
                IconColumn::make('is_active')
                    ->label('Aktivan')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options([
                        'medication' => 'Lijek',
                        'vaccine' => 'Vakcina',
                        'consumable' => 'Potrošni',
                        'controlled_substance' => 'Kontrolirana',
                        'diet' => 'Dijeta',
                        'other' => 'Ostalo',
                    ]),
                TernaryFilter::make('is_controlled')
                    ->label('Kontrolirana'),
                TernaryFilter::make('is_low_stock')
                    ->label('Niska zaliha')
                    ->queries(
                        true: fn (Builder $query) => $query->whereRaw('(SELECT SUM(quantity_remaining) FROM inventory_batches WHERE inventory_item_id = inventory_items.id AND status = \'active\') <= min_stock_level'),
                        false: fn (Builder $query) => $query,
                    ),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInventoryItems::route('/'),
            'create' => CreateInventoryItem::route('/create'),
            'view' => ViewInventoryItem::route('/{record}'),
            'edit' => EditInventoryItem::route('/{record}/edit'),
        ];
    }
}
