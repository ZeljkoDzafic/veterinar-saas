<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\ServicePackageResource\Pages\CreateServicePackage;
use App\Filament\Practice\Resources\ServicePackageResource\Pages\EditServicePackage;
use App\Filament\Practice\Resources\ServicePackageResource\Pages\ListServicePackages;
use App\Filament\Support\DepositsPackagesAccess;
use App\Models\Service;
use App\Models\ServicePackage;
use App\Support\Authorization\PanelAccess;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** E-02: katalog paketa usluga. Cijena je podešavanje ambulante (prazno = paket se ne može prodati). */
class ServicePackageResource extends Resource
{
    use DepositsPackagesAccess;

    protected static ?string $model = ServicePackage::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-gift';

    protected static string|\UnitEnum|null $navigationGroup = 'Naplata i inventar';

    protected static ?int $navigationSort = 31;

    public static function getNavigationLabel(): string
    {
        return __('packages.catalog.nav');
    }

    public static function getModelLabel(): string
    {
        return __('packages.catalog.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('packages.catalog.plural');
    }

    public static function canCreate(): bool
    {
        return self::featureEnabled() && PanelAccess::allows('invoice.create');
    }

    public static function canEdit($record): bool
    {
        return self::canCreate();
    }

    public static function canDelete($record): bool
    {
        return false; // deaktivira se: prodani paketi čuvaju snimak, ali katalog ostaje za izvještaje
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $k) => __('packages.catalog.'.$k);

        return $schema->components([
            Section::make($t('section'))->schema([
                TextInput::make('name')->label($t('name'))->required()->maxLength(160),
                Textarea::make('description')->label($t('description'))->rows(2),
                Select::make('service_ids')->label($t('services'))->multiple()->required()->native(false)
                    ->options(fn () => Service::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all()),
                TextInput::make('sessions')->label($t('sessions'))->numeric()->required()->minValue(1)->maxValue(1000),
                TextInput::make('price')->label($t('price'))->numeric()->minValue(0)->helperText($t('price_help')),
                TextInput::make('currency')->label($t('currency'))->default('BAM')->required()->length(3),
                TextInput::make('vat_rate')->label($t('vat_rate'))->numeric()->minValue(0)->maxValue(100)->helperText($t('vat_help')),
                TextInput::make('validity_days')->label($t('validity_days'))->numeric()->minValue(1)->maxValue(3650),
                Toggle::make('refundable')->label($t('refundable'))->default(true),
                TextInput::make('refund_window_days')->label($t('refund_window_days'))->numeric()->minValue(0)->maxValue(3650)->helperText($t('refund_window_help')),
                Toggle::make('is_active')->label($t('is_active'))->default(true),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $k) => __('packages.catalog.'.$k);

        return $table->columns([
            TextColumn::make('name')->label($t('name'))->searchable(),
            TextColumn::make('sessions')->label($t('sessions')),
            TextColumn::make('price')->label($t('price'))->formatStateUsing(fn ($state, ServicePackage $r) => $state === null ? $t('no_price') : number_format((float) $state, 2, ',', '.').' '.$r->currency),
            TextColumn::make('validity_days')->label($t('validity_days'))->placeholder('-'),
            IconColumn::make('is_active')->label($t('is_active'))->boolean(),
        ])->recordActions([EditAction::make()])->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServicePackages::route('/'),
            'create' => CreateServicePackage::route('/create'),
            'edit' => EditServicePackage::route('/{record}/edit'),
        ];
    }
}
