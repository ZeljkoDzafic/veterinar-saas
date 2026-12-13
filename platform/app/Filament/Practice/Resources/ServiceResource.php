<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\ServiceResource\Pages\CreateService;
use App\Filament\Practice\Resources\ServiceResource\Pages\EditService;
use App\Filament\Practice\Resources\ServiceResource\Pages\ListServices;
use App\Filament\Practice\Resources\ServiceResource\Pages\ViewService;
use App\Domain\Billing\DepositsPackagesFeature;
use App\Filament\Support\TranslatedResource;
use App\Models\Service;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use App\Support\Tenancy\TenantContext;

class ServiceResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Service::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cube';

    protected static string|\UnitEnum|null $navigationGroup = 'Klinika';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Osnovne informacije')
                ->schema([
                    TextInput::make('code')
                        ->label('Šifra')
                        ->maxLength(50)
                        ->unique(ignoreRecord: true),
                    TextInput::make('name')
                        ->label('Naziv')
                        ->required(),
                    Textarea::make('description')
                        ->label('Opis')
                        ->rows(3),
                    Select::make('type')
                        ->options([
                            'consultation' => 'Konsultacija',
                            'vaccination' => 'Vakcinacija',
                            'surgery' => 'Kirurgija',
                            'hospitalization' => 'Hospitalizacija',
                            'emergency' => 'Hitni slučaj',
                            'imaging' => 'Slikanje',
                            'dental' => 'Stomatologija',
                            'lab' => 'Laboratorij',
                            'telemedicine' => 'Telemedicina',
                            'euthanasia' => 'Eutanazija',
                        ])
                        ->required(),
                    Select::make('booking_mode')
                        ->label('Način rezervacije')
                        ->options([
                            'direct' => 'Direktno',
                            'indirect' => 'Preko recepcije',
                            'staff_only' => 'Samo osoblje',
                            'emergency' => 'Hitni',
                            'surgery' => 'Kirurgija',
                            'hospitalization' => 'Hospitalizacija',
                        ])
                        ->default('indirect'),
                ])->columns(2),

            Section::make('Trajanje i buffere')
                ->schema([
                    TextInput::make('duration_minutes')
                        ->label('Trajanje (min)')
                        ->numeric()
                        ->default(15),
                    TextInput::make('buffer_before_minutes')
                        ->label('Buffer prije (min)')
                        ->numeric()
                        ->default(5),
                    TextInput::make('buffer_after_minutes')
                        ->label('Buffer poslije (min)')
                        ->numeric()
                        ->default(5),
                ])->columns(3),

            Section::make('Resursi i ograničenja')
                ->schema([
                    KeyValue::make('required_resources')
                        ->label('Obavezni resursi')
                        ->keyLabel('Tip resursa')
                        ->valueLabel('Uloga/ID')
                        ->default(['resource_type' => '', 'resource_id' => '', 'role' => '']),
                    KeyValue::make('required_practitioner_roles')
                        ->label('Obavezne uloge veterinarstva')
                        ->keyLabel('Uloga')
                        ->valueLabel('Količina'),
                    KeyValue::make('allowed_species')
                        ->label('Dopuštene vrste')
                        ->keyLabel('Vrsta')
                        ->valueLabel('Dopušteno'),
                    KeyValue::make('contraindicated_conditions')
                        ->label('Kontraindikacije')
                        ->keyLabel('Stanje')
                        ->valueLabel('Opis'),
                ])->columns(2),

            Section::make('Postavke')
                ->schema([
                    Toggle::make('requires_consent')
                        ->label('Zahtijeva pristanko')
                        ->default(false),
                    Toggle::make('is_active')
                        ->label('Aktivan')
                        ->default(true),
                    Toggle::make('is_emergency')
                        ->label('Hitna usluga')
                        ->default(false),
                    Toggle::make('is_surgery')
                        ->label('Kirurška usluga')
                        ->default(false),
                    Toggle::make('is_hospitalization')
                        ->label('Hospitalizacijska usluga')
                        ->default(false),
                ])->columns(3),

            // E-02: pravilo depozita po usluzi. Vidljivo samo uz uključenu funkciju; iznos popunjava ambulanta (nema zadanih cijena).
            Section::make(__('deposits.rule.section'))
                ->description(__('deposits.rule.help'))
                ->visible(fn () => app(DepositsPackagesFeature::class)->enabledFor(app(TenantContext::class)->getTenantId()))
                ->schema([
                    Select::make('deposit_mode')->label(__('deposits.rule.mode'))->native(false)->default('none')->live()
                        ->options(['none' => __('deposits.rule.modes.none'), 'fixed' => __('deposits.rule.modes.fixed'), 'percent' => __('deposits.rule.modes.percent')]),
                    TextInput::make('deposit_value')->label(__('deposits.rule.value'))->numeric()->minValue(0.01)->maxValue(fn (Get $get) => $get('deposit_mode') === 'percent' ? 100 : 1000000)
                        ->required(fn (Get $get) => in_array($get('deposit_mode'), ['fixed', 'percent'], true))
                        ->visible(fn (Get $get) => in_array($get('deposit_mode'), ['fixed', 'percent'], true))->helperText(__('deposits.rule.value_help')),
                    TextInput::make('deposit_due_hours')->label(__('deposits.rule.due_hours'))->numeric()->minValue(1)->maxValue(720)
                        ->visible(fn (Get $get) => $get('deposit_mode') !== 'none')->helperText(__('deposits.rule.due_hours_help')),
                    TextInput::make('deposit_refund_hours')->label(__('deposits.rule.refund_hours'))->numeric()->minValue(0)->maxValue(720)
                        ->visible(fn (Get $get) => $get('deposit_mode') !== 'none')->helperText(__('deposits.rule.refund_hours_help')),
                    Toggle::make('deposit_forfeit_on_no_show')->label(__('deposits.rule.forfeit_no_show'))->default(true)
                        ->visible(fn (Get $get) => $get('deposit_mode') !== 'none'),
                ])->columns(2),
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
                    ->weight('medium'),
                TextColumn::make('type')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'consultation' => 'primary',
                        'vaccination' => 'success',
                        'surgery' => 'danger',
                        'hospitalization' => 'info',
                        'emergency' => 'warning',
                        'imaging' => 'gray',
                        'dental' => 'purple',
                        'lab' => 'pink',
                        'telemedicine' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'consultation' => 'Konsultacija',
                        'vaccination' => 'Vakcinacija',
                        'surgery' => 'Kirurgija',
                        'hospitalization' => 'Hospitalizacija',
                        'emergency' => 'Hitni',
                        'imaging' => 'Slikanje',
                        'dental' => 'Stomatologija',
                        'lab' => 'Laboratorij',
                        'telemedicine' => 'Telemed.',
                        'euthanasia' => 'Eutanazija',
                        default => $state,
                    }),
                TextColumn::make('booking_mode')
                    ->label('Rezervacija')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'direct' => 'success',
                        'indirect' => 'primary',
                        'staff_only' => 'gray',
                        'emergency' => 'danger',
                        'surgery' => 'warning',
                        'hospitalization' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'direct' => 'Direktno',
                        'indirect' => 'Preko recepcije',
                        'staff_only' => 'Samo osoblje',
                        'emergency' => 'Hitni',
                        'surgery' => 'Kirurgija',
                        'hospitalization' => 'Hospitalizacija',
                        default => $state,
                    }),
                TextColumn::make('duration_minutes')
                    ->label('Trajanje')
                    ->suffix(' min')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktivan')
                    ->boolean(),
                IconColumn::make('requires_consent')
                    ->label('Pristanko')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options([
                        'consultation' => 'Konsultacija',
                        'vaccination' => 'Vakcinacija',
                        'surgery' => 'Kirurgija',
                        'hospitalization' => 'Hospitalizacija',
                        'emergency' => 'Hitni',
                        'imaging' => 'Slikanje',
                        'dental' => 'Stomatologija',
                        'lab' => 'Laboratorij',
                        'telemedicine' => 'Telemedicina',
                        'euthanasia' => 'Eutanazija',
                    ]),
                TernaryFilter::make('is_active')
                    ->label('Aktivan'),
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
            'index' => ListServices::route('/'),
            'create' => CreateService::route('/create'),
            'view' => ViewService::route('/{record}'),
            'edit' => EditService::route('/{record}/edit'),
        ];
    }
}
