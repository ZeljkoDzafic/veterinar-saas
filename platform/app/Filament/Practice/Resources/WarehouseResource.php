<?php

namespace App\Filament\Practice\Resources;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Actions\EditAction;
use App\Filament\Practice\Resources\WarehouseResource\Pages\ListWarehouses;
use App\Filament\Practice\Resources\WarehouseResource\Pages\CreateWarehouse;
use App\Filament\Practice\Resources\WarehouseResource\Pages\EditWarehouse;
use App\Filament\Practice\Resources\WarehouseResource\Pages;
use App\Filament\Support\TranslatedResource;
use App\Models\Warehouse;
use App\Support\Authorization\PanelAccess;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class WarehouseResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Warehouse::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-building-storefront';

    protected static string | \UnitEnum | null $navigationGroup = 'Naplata i inventar';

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

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                TextInput::make('name')->label(__('inventory.fields.name'))->required()->maxLength(255),
                TextInput::make('code')->label(__('inventory.fields.code'))->required()->maxLength(50)
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule) => $rule->whereNull('deleted_at')),
                Select::make('kind')->label(__('inventory.fields.kind'))
                    ->options(collect(Warehouse::KINDS)->mapWithKeys(fn (string $k) => [$k => __("inventory.kinds.{$k}")])->all())
                    ->required()->default(Warehouse::KIND_UNIT),
                Toggle::make('is_active')->label(__('inventory.fields.active'))->default(true),
                TextInput::make('address')->label(__('inventory.fields.address'))->maxLength(255),
                Textarea::make('notes')->label(__('inventory.fields.notes'))->columnSpanFull(),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('inventory.fields.name'))->searchable()->sortable(),
                TextColumn::make('code')->label(__('inventory.fields.code'))->searchable(),
                TextColumn::make('kind')->label(__('inventory.fields.kind'))->badge()
                    ->formatStateUsing(fn (string $state) => __("inventory.kinds.{$state}")),
                IconColumn::make('is_default')->label(__('inventory.fields.default'))->boolean(),
                IconColumn::make('is_active')->label(__('inventory.fields.active'))->boolean(),
            ])
            ->recordActions([EditAction::make()])
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWarehouses::route('/'),
            'create' => CreateWarehouse::route('/create'),
            'edit' => EditWarehouse::route('/{record}/edit'),
        ];
    }
}
