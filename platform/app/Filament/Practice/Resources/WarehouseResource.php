<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\WarehouseResource\Pages;
use App\Filament\Support\TranslatedResource;
use App\Models\Warehouse;
use App\Support\Authorization\PanelAccess;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class WarehouseResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Warehouse::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationGroup = 'Naplata i inventar';

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('inventory.warehouse');
    }

    public static function getPluralModelLabel(): string
    {
        return __('inventory.warehouses');
    }

    protected static function visibleToWarehouseRole(): bool
    {
        return true;
    }

    public static function canViewAny(): bool
    {
        return PanelAccess::allows('inventory.view');
    }

    public static function canCreate(): bool
    {
        return PanelAccess::allows('warehouse.manage');
    }

    public static function canEdit($record): bool
    {
        return PanelAccess::allows('warehouse.manage');
    }

    public static function canDelete($record): bool
    {
        return false; // skladiste se deaktivira, ne brise (serije i kretanja ga referenciraju)
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->schema([
                Forms\Components\TextInput::make('name')->label(__('inventory.fields.name'))->required()->maxLength(255),
                Forms\Components\TextInput::make('code')->label(__('inventory.fields.code'))->required()->maxLength(50)
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule) => $rule->whereNull('deleted_at')),
                Forms\Components\Select::make('kind')->label(__('inventory.fields.kind'))
                    ->options(collect(Warehouse::KINDS)->mapWithKeys(fn (string $k) => [$k => __("inventory.kinds.{$k}")])->all())
                    ->required()->default(Warehouse::KIND_UNIT),
                Forms\Components\Toggle::make('is_active')->label(__('inventory.fields.active'))->default(true),
                Forms\Components\TextInput::make('address')->label(__('inventory.fields.address'))->maxLength(255),
                Forms\Components\Textarea::make('notes')->label(__('inventory.fields.notes'))->columnSpanFull(),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label(__('inventory.fields.name'))->searchable()->sortable(),
                Tables\Columns\TextColumn::make('code')->label(__('inventory.fields.code'))->searchable(),
                Tables\Columns\TextColumn::make('kind')->label(__('inventory.fields.kind'))->badge()
                    ->formatStateUsing(fn (string $state) => __("inventory.kinds.{$state}")),
                Tables\Columns\IconColumn::make('is_default')->label(__('inventory.fields.default'))->boolean(),
                Tables\Columns\IconColumn::make('is_active')->label(__('inventory.fields.active'))->boolean(),
            ])
            ->actions([Tables\Actions\EditAction::make()])
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWarehouses::route('/'),
            'create' => Pages\CreateWarehouse::route('/create'),
            'edit' => Pages\EditWarehouse::route('/{record}/edit'),
        ];
    }
}
