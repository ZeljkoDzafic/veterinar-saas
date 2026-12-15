<?php

namespace App\Filament\Platform\Resources\Organizations;

use App\Domain\Billing\Plans\PlanCatalog;
use App\Filament\Platform\Resources\Organizations\Pages\CreateOrganization;
use App\Filament\Platform\Resources\Organizations\Pages\EditOrganization;
use App\Filament\Platform\Resources\Organizations\Pages\ListOrganizations;
use App\Filament\Platform\Resources\Organizations\Pages\ViewOrganization;
use App\Filament\Platform\Resources\Organizations\RelationManagers\ViewMemberships;
use App\Filament\Platform\Resources\Organizations\RelationManagers\ViewPractitioners;
use App\Filament\Platform\Resources\Organizations\RelationManagers\ViewUsers;
use App\Models\Country;
use App\Models\Organization;
use App\Support\Geo\Filament\GeoFields;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Str;

class OrganizationResource extends Resource
{
    protected static ?string $model = Organization::class;

    protected static ?string $modelLabel = 'organizacija';

    protected static ?string $pluralModelLabel = 'Organizacije';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office';

    protected static string|\UnitEnum|null $navigationGroup = 'Organizacije i korisnici';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Osnovne informacije')
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (string $operation, $state, Set $set) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
                    TextInput::make('slug')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->disabled(fn ($operation) => $operation === 'view'),
                    Textarea::make('description')
                        ->columnSpanFull(),
                    Select::make('organization_type')
                        ->label(__('groups.fields.type'))
                        ->options(collect(['standalone', 'headquarters', 'pharmacy', 'clinic'])->mapWithKeys(fn (string $t) => [$t => __("groups.types.{$t}")])->all())
                        ->default('standalone')
                        ->required()
                        ->live()
                        ->helperText(__('groups.fields.type_help', ['pharmacies' => config('groups.limits.pharmacy'), 'clinics' => config('groups.limits.clinic')])),
                    Select::make('parent_id')
                        ->label(__('groups.fields.parent'))
                        ->options(fn () => Organization::query()->where('organization_type', 'headquarters')->pluck('name', 'id'))
                        ->searchable()
                        ->preload()
                        ->required(fn (Get $get) => in_array($get('organization_type'), ['pharmacy', 'clinic'], true))
                        ->visible(fn (Get $get) => in_array($get('organization_type'), ['pharmacy', 'clinic'], true)),
                    Select::make('status')
                        ->options([
                            'pending' => 'Na čekanju',
                            'active' => 'Aktivna',
                            'suspended' => 'Suspendovana',
                            'closed' => 'Zatvorena',
                        ])
                        ->required()
                        ->default('pending'),
                ])->columns(2),

            Section::make('Kontakt i lokacija')
                ->schema([
                    TextInput::make('address'),
                    ...GeoFields::city(),
                    Select::make('country_code')
                        ->label('Država')
                        ->options(Country::query()->pluck('name_bs', 'code'))
                        ->searchable()
                        ->preload(),
                    TextInput::make('postal_code')
                        ->label('Poštanski broj'),
                    TextInput::make('phone')
                        ->tel(),
                    TextInput::make('email')
                        ->email(),
                    TextInput::make('website')
                        ->url(),
                ])->columns(2),

            Section::make('Regulatorno')
                ->schema([
                    TextInput::make('license_number')
                        ->label('Broj licence'),
                    TextInput::make('vat_number')
                        ->label('PDV/PIB broj'),
                    Select::make('fiscalization_jurisdiction')
                        ->label('Fiskalizacija')
                        ->options([
                            'fbi' => 'Federacija BiH',
                            'rs' => 'Republika Srpska',
                            'serbia' => 'Srbija',
                            'mk' => 'Severna Makedonija',
                        ])
                        ->placeholder('—'),
                ])->columns(2),

            Section::make('Pretplata')
                ->schema([
                    Select::make('plan_code')
                        ->label(__('plans.admin.field'))
                        ->options(fn () => app(PlanCatalog::class)->options())
                        ->placeholder(__('plans.admin.none'))
                        ->helperText(__('plans.admin.help'))
                        ->native(false),
                    DateTimePicker::make('trial_ends_at')
                        ->label('Kraj probnog perioda'),
                    DateTimePicker::make('subscription_ends_at')
                        ->label('Kraj pretplate'),
                ])->columns(2),

            Section::make('Postavke i branding')
                ->schema([
                    KeyValue::make('settings')
                        ->label('Postavke')
                        ->keyLabel('Ključ')
                        ->valueLabel('Vrijednost'),
                    KeyValue::make('branding')
                        ->label('Branding')
                        ->keyLabel('Ključ')
                        ->valueLabel('Vrijednost'),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('slug')
                    ->searchable()
                    ->badge()
                    ->color('gray'),
                TextColumn::make('organization_type')
                    ->label(__('groups.fields.type'))
                    ->badge()
                    ->formatStateUsing(fn (string $state) => __("groups.types.{$state}")),
                TextColumn::make('parent.name')
                    ->label(__('groups.fields.parent'))
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('city')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('country.name_bs')
                    ->label('Država')
                    ->toggleable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'pending' => 'warning',
                        'active' => 'success',
                        'suspended' => 'danger',
                        'closed' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Na čekanju',
                        'active' => 'Aktivna',
                        'suspended' => 'Suspendovana',
                        'closed' => 'Zatvorena',
                        default => $state,
                    }),
                TextColumn::make('plan_code')
                    ->label(__('plans.admin.field'))
                    ->badge()
                    ->placeholder(__('plans.admin.none'))
                    ->toggleable(),
                TextColumn::make('trial_ends_at')
                    ->label('Probni period')
                    ->dateTime()
                    ->toggleable(),
                TextColumn::make('subscription_ends_at')
                    ->label('Pretplata do')
                    ->dateTime()
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Kreirana')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Na čekanju',
                        'active' => 'Aktivna',
                        'suspended' => 'Suspendovana',
                        'closed' => 'Zatvorena',
                    ]),
                SelectFilter::make('country_code')
                    ->label('Država')
                    ->options(Country::query()->pluck('name_bs', 'code')),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('activate')
                    ->label('Aktiviraj')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Organization $record) => $record->status !== 'active')
                    ->requiresConfirmation()
                    ->action(fn (Organization $record) => $record->update(['status' => 'active'])),
                Action::make('suspend')
                    ->label('Suspenduj')
                    ->icon('heroicon-o-pause-circle')
                    ->color('warning')
                    ->visible(fn (Organization $record) => $record->status === 'active')
                    ->requiresConfirmation()
                    ->action(fn (Organization $record) => $record->update(['status' => 'suspended'])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    BulkAction::make('activate')
                        ->label('Aktiviraj odabrane')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['status' => 'active'])),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            ViewUsers::class,
            ViewPractitioners::class,
            ViewMemberships::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrganizations::route('/'),
            'create' => CreateOrganization::route('/create'),
            'view' => ViewOrganization::route('/{record}'),
            'edit' => EditOrganization::route('/{record}/edit'),
        ];
    }
}
