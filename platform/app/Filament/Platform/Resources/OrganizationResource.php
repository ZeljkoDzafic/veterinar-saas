<?php

namespace App\Filament\Platform\Resources;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Set;
use Str;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\BulkAction;
use App\Filament\Platform\Resources\OrganizationResource\RelationManagers\ViewUsers;
use App\Filament\Platform\Resources\OrganizationResource\RelationManagers\ViewPractitioners;
use App\Filament\Platform\Resources\OrganizationResource\RelationManagers\ViewMemberships;
use App\Filament\Platform\Resources\OrganizationResource\Pages\ListOrganizations;
use App\Filament\Platform\Resources\OrganizationResource\Pages\CreateOrganization;
use App\Filament\Platform\Resources\OrganizationResource\Pages\ViewOrganization;
use App\Filament\Platform\Resources\OrganizationResource\Pages\EditOrganization;
use App\Filament\Platform\Resources\OrganizationResource\Pages;
use App\Filament\Platform\Resources\OrganizationResource\RelationManagers;
use App\Models\Country;
use App\Models\Organization;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class OrganizationResource extends Resource
{
    protected static ?string $model = Organization::class;

    protected static ?string $modelLabel = 'organizacija';

    protected static ?string $pluralModelLabel = 'Organizacije';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-building-office';

    protected static string | \UnitEnum | null $navigationGroup = 'Organizacije i korisnici';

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
                    TextInput::make('city'),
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
                        ->default('fbi'),
                ])->columns(2),

            Section::make('Pretplata')
                ->schema([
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
                BadgeColumn::make('status')
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'active',
                        'danger' => 'suspended',
                        'gray' => 'closed',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Na čekanju',
                        'active' => 'Aktivna',
                        'suspended' => 'Suspendovana',
                        'closed' => 'Zatvorena',
                        default => $state,
                    }),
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
