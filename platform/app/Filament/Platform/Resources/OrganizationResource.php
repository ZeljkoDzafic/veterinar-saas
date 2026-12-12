<?php

namespace App\Filament\Platform\Resources;

use App\Filament\Platform\Resources\OrganizationResource\Pages;
use App\Filament\Platform\Resources\OrganizationResource\RelationManagers;
use App\Models\Country;
use App\Models\Organization;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class OrganizationResource extends Resource
{
    protected static ?string $model = Organization::class;

    protected static ?string $modelLabel = 'organizacija';

    protected static ?string $pluralModelLabel = 'Organizacije';

    protected static ?string $navigationIcon = 'heroicon-o-building-office';

    protected static ?string $navigationGroup = 'Organizacije i korisnici';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Osnovne informacije')
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (string $operation, $state, Forms\Set $set) => $operation === 'create' ? $set('slug', \Str::slug($state)) : null),
                    Forms\Components\TextInput::make('slug')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->disabled(fn ($operation) => $operation === 'view'),
                    Forms\Components\Textarea::make('description')
                        ->columnSpanFull(),
                    Forms\Components\Select::make('organization_type')
                        ->label(__('groups.fields.type'))
                        ->options(collect(['standalone', 'headquarters', 'pharmacy', 'clinic'])->mapWithKeys(fn (string $t) => [$t => __("groups.types.{$t}")])->all())
                        ->default('standalone')
                        ->required()
                        ->live()
                        ->helperText(__('groups.fields.type_help', ['pharmacies' => config('groups.limits.pharmacy'), 'clinics' => config('groups.limits.clinic')])),
                    Forms\Components\Select::make('parent_id')
                        ->label(__('groups.fields.parent'))
                        ->options(fn () => Organization::query()->where('organization_type', 'headquarters')->pluck('name', 'id'))
                        ->searchable()
                        ->preload()
                        ->required(fn (Forms\Get $get) => in_array($get('organization_type'), ['pharmacy', 'clinic'], true))
                        ->visible(fn (Forms\Get $get) => in_array($get('organization_type'), ['pharmacy', 'clinic'], true)),
                    Forms\Components\Select::make('status')
                        ->options([
                            'pending' => 'Na čekanju',
                            'active' => 'Aktivna',
                            'suspended' => 'Suspendovana',
                            'closed' => 'Zatvorena',
                        ])
                        ->required()
                        ->default('pending'),
                ])->columns(2),

            Forms\Components\Section::make('Kontakt i lokacija')
                ->schema([
                    Forms\Components\TextInput::make('address'),
                    Forms\Components\TextInput::make('city'),
                    Forms\Components\Select::make('country_code')
                        ->label('Država')
                        ->options(Country::query()->pluck('name_bs', 'code'))
                        ->searchable()
                        ->preload(),
                    Forms\Components\TextInput::make('postal_code')
                        ->label('Poštanski broj'),
                    Forms\Components\TextInput::make('phone')
                        ->tel(),
                    Forms\Components\TextInput::make('email')
                        ->email(),
                    Forms\Components\TextInput::make('website')
                        ->url(),
                ])->columns(2),

            Forms\Components\Section::make('Regulatorno')
                ->schema([
                    Forms\Components\TextInput::make('license_number')
                        ->label('Broj licence'),
                    Forms\Components\TextInput::make('vat_number')
                        ->label('PDV/PIB broj'),
                    Forms\Components\Select::make('fiscalization_jurisdiction')
                        ->label('Fiskalizacija')
                        ->options([
                            'fbi' => 'Federacija BiH',
                            'rs' => 'Republika Srpska',
                            'serbia' => 'Srbija',
                            'mk' => 'Severna Makedonija',
                        ])
                        ->default('fbi'),
                ])->columns(2),

            Forms\Components\Section::make('Pretplata')
                ->schema([
                    Forms\Components\DateTimePicker::make('trial_ends_at')
                        ->label('Kraj probnog perioda'),
                    Forms\Components\DateTimePicker::make('subscription_ends_at')
                        ->label('Kraj pretplate'),
                ])->columns(2),

            Forms\Components\Section::make('Postavke i branding')
                ->schema([
                    Forms\Components\KeyValue::make('settings')
                        ->label('Postavke')
                        ->keyLabel('Ključ')
                        ->valueLabel('Vrijednost'),
                    Forms\Components\KeyValue::make('branding')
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
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('slug')
                    ->searchable()
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('organization_type')
                    ->label(__('groups.fields.type'))
                    ->badge()
                    ->formatStateUsing(fn (string $state) => __("groups.types.{$state}")),
                Tables\Columns\TextColumn::make('parent.name')
                    ->label(__('groups.fields.parent'))
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('city')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('country.name_bs')
                    ->label('Država')
                    ->toggleable(),
                Tables\Columns\BadgeColumn::make('status')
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
                Tables\Columns\TextColumn::make('trial_ends_at')
                    ->label('Probni period')
                    ->dateTime()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('subscription_ends_at')
                    ->label('Pretplata do')
                    ->dateTime()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Kreirana')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Na čekanju',
                        'active' => 'Aktivna',
                        'suspended' => 'Suspendovana',
                        'closed' => 'Zatvorena',
                    ]),
                Tables\Filters\SelectFilter::make('country_code')
                    ->label('Država')
                    ->options(Country::query()->pluck('name_bs', 'code')),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('activate')
                    ->label('Aktiviraj')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Organization $record) => $record->status !== 'active')
                    ->requiresConfirmation()
                    ->action(fn (Organization $record) => $record->update(['status' => 'active'])),
                Tables\Actions\Action::make('suspend')
                    ->label('Suspenduj')
                    ->icon('heroicon-o-pause-circle')
                    ->color('warning')
                    ->visible(fn (Organization $record) => $record->status === 'active')
                    ->requiresConfirmation()
                    ->action(fn (Organization $record) => $record->update(['status' => 'suspended'])),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\BulkAction::make('activate')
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
            RelationManagers\ViewUsers::class,
            RelationManagers\ViewPractitioners::class,
            RelationManagers\ViewMemberships::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrganizations::route('/'),
            'create' => Pages\CreateOrganization::route('/create'),
            'view' => Pages\ViewOrganization::route('/{record}'),
            'edit' => Pages\EditOrganization::route('/{record}/edit'),
        ];
    }
}
