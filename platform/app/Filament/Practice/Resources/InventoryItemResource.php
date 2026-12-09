<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\InventoryItemResource\Pages;
use App\Models\InventoryItem;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class InventoryItemResource extends Resource
{
    protected static ?string $model = InventoryItem::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube-transparent';

    protected static ?string $navigationGroup = 'Naplata i inventar';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Osnovne informacije')
                ->schema([
                    Forms\Components\TextInput::make('code')
                        ->label('Šifra/SKU')
                        ->maxLength(50)
                        ->unique(ignoreRecord: true),
                    Forms\Components\TextInput::make('name')
                        ->label('Naziv')
                        ->required(),
                    Forms\Components\KeyValue::make('name_localized')
                        ->label('Naziv (lokalizirano)')
                        ->keyLabel('Jezik')
                        ->valueLabel('Naziv'),
                    Forms\Components\Select::make('type')
                        ->options([
                            'medication' => 'Lijek',
                            'vaccine' => 'Vakcina',
                            'consumable' => 'Potrošni materijal',
                            'controlled_substance' => 'Kontrolirana supstanca',
                            'diet' => 'Dijeta',
                            'other' => 'Ostalo',
                        ])
                        ->required(),
                    Forms\Components\TextInput::make('manufacturer')
                        ->label('Proizvođač'),
                    Forms\Components\TextInput::make('atc_vet_code')
                        ->label('ATCvet šifra'),
                ])->columns(2),

            Forms\Components\Section::make('Sastav i oblik')
                ->schema([
                    Forms\Components\TextInput::make('active_ingredient')
                        ->label('Aktivna supstanca'),
                    Forms\Components\TextInput::make('concentration')
                        ->label('Koncentracija')
                        ->placeholder('npr. 50 mg/ml'),
                    Forms\Components\TextInput::make('form')
                        ->label('Farmaceutski oblik')
                        ->placeholder('tableta, injekcija, sirup...'),
                    Forms\Components\TextInput::make('pack_size')
                        ->label('Veličina pakiranja')
                        ->placeholder('npr. 10 x 1 ml'),
                ])->columns(2),

            Forms\Components\Section::make('Indikacije i vrste')
                ->schema([
                    Forms\Components\KeyValue::make('target_species')
                        ->label('Ciljne vrste')
                        ->keyLabel('Vrsta')
                        ->valueLabel('Dopušteno'),
                    Forms\Components\KeyValue::make('indications')
                        ->label('Indikacije')
                        ->keyLabel('Stanje')
                        ->valueLabel('Opis'),
                    Forms\Components\KeyValue::make('contraindications')
                        ->label('Kontraindikacije')
                        ->keyLabel('Stanje')
                        ->valueLabel('Opis'),
                    Forms\Components\KeyValue::make('withdrawal_times')
                        ->label('Vremena odigravanja')
                        ->keyLabel('Tip')
                        ->valueLabel('Dana')
                        ->default(['meat_days' => 0, 'milk_days' => 0, 'eggs_days' => 0]),
                ])->columns(2),

            Forms\Components\Section::make('Skladštenje i praćenje')
                ->schema([
                    Forms\Components\Toggle::make('requires_cold_chain')
                        ->label('Zahtijeva hladni lanac')
                        ->default(false),
                    Forms\Components\Toggle::make('is_controlled')
                        ->label('Kontrolirana supstanca')
                        ->default(false),
                    Forms\Components\Select::make('controlled_schedule')
                        ->label('Raspored kontroliranih')
                        ->options([
                            'I' => 'I',
                            'II' => 'II',
                            'III' => 'III',
                            'IV' => 'IV',
                            'V' => 'V',
                        ])
                        ->visible(fn (Forms\Get $get) => $get('is_controlled')),
                    Forms\Components\Toggle::make('requires_batch_tracking')
                        ->label('Praćenje batch-eva')
                        ->default(false),
                    Forms\Components\Toggle::make('requires_expiry_tracking')
                        ->label('Praćenje isteka')
                        ->default(true),
                ])->columns(2),

            Forms\Components\Section::make('Zalihe i cijene')
                ->schema([
                    Forms\Components\TextInput::make('min_stock_level')
                        ->label('Minimalna zaliha')
                        ->numeric()
                        ->step(0.001)
                        ->default(0),
                    Forms\Components\TextInput::make('reorder_level')
                        ->label('Razina narudžbe')
                        ->numeric()
                        ->step(0.001)
                        ->default(0),
                    Forms\Components\TextInput::make('reorder_quantity')
                        ->label('Količina narudžbe')
                        ->numeric()
                        ->step(0.001)
                        ->default(0),
                    Forms\Components\TextInput::make('default_unit')
                        ->label('Zadana jedinica')
                        ->default('kom'),
                    Forms\Components\TextInput::make('purchase_price')
                        ->label('Nabavna cijena')
                        ->numeric()
                        ->step(0.0001)
                        ->prefix('BAM'),
                    Forms\Components\TextInput::make('sale_price')
                        ->label('Prodajna cijena')
                        ->numeric()
                        ->step(0.01)
                        ->prefix('BAM'),
                    Forms\Components\TextInput::make('vat_rate')
                        ->label('PDV %')
                        ->numeric()
                        ->step(0.01)
                        ->default(17.00),
                ])->columns(4),

            Forms\Components\Section::make('Status')
                ->schema([
                    Forms\Components\Toggle::make('is_active')
                        ->label('Aktivan')
                        ->default(true),
                ])->columns(1),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Šifra')
                    ->searchable()
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('name')
                    ->label('Naziv')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->limit(40),
                Tables\Columns\BadgeColumn::make('type')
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
                Tables\Columns\TextColumn::make('total_stock')
                    ->label('Ukupno na stanju')
                    ->getStateUsing(fn (InventoryItem $record) => $record->getTotalStock())
                    ->numeric(3)
                    ->suffix(fn (InventoryItem $record) => ' '.$record->default_unit)
                    ->color(fn (InventoryItem $record) => $record->isLowStock() ? 'danger' : ($record->needsReorder() ? 'warning' : 'success'))
                    ->sortable(),
                Tables\Columns\IconColumn::make('requires_cold_chain')
                    ->label('Hladni lanac')
                    ->boolean()
                    ->trueIcon('heroicon-o-snowflake')
                    ->trueColor('info'),
                Tables\Columns\IconColumn::make('is_controlled')
                    ->label('Kontrolirana')
                    ->boolean()
                    ->trueColor('danger'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktivan')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'medication' => 'Lijek',
                        'vaccine' => 'Vakcina',
                        'consumable' => 'Potrošni',
                        'controlled_substance' => 'Kontrolirana',
                        'diet' => 'Dijeta',
                        'other' => 'Ostalo',
                    ]),
                Tables\Filters\TernaryFilter::make('is_controlled')
                    ->label('Kontrolirana'),
                Tables\Filters\TernaryFilter::make('is_low_stock')
                    ->label('Niska zaliha')
                    ->queries(
                        true: fn (Builder $query) => $query->whereRaw('(SELECT SUM(quantity_remaining) FROM inventory_batches WHERE inventory_item_id = inventory_items.id AND status = \'active\') <= min_stock_level'),
                        false: fn (Builder $query) => $query,
                    ),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('view_batches')
                    ->label('Batch-evi')
                    ->icon('heroicon-o-cube')
                    ->url(fn (InventoryItem $record) => InventoryBatchResource::getUrl('index', ['item' => $record->id])),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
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
            'index' => Pages\ListInventoryItems::route('/'),
            'create' => Pages\CreateInventoryItem::route('/create'),
            'view' => Pages\ViewInventoryItem::route('/{record}'),
            'edit' => Pages\EditInventoryItem::route('/{record}/edit'),
        ];
    }
}
