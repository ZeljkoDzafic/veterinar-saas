<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\OwnerResource\Pages;
use App\Filament\Practice\Resources\OwnerResource\RelationManagers;
use App\Filament\Support\TranslatedResource;
use App\Models\Country;
use App\Models\Owner;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class OwnerResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Owner::class;

    protected static ?string $navigationIcon = 'heroicon-o-user';

    protected static ?string $navigationGroup = 'Vlasnici i pacijenti';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Osobne informacije')
                ->schema([
                    Forms\Components\TextInput::make('first_name')
                        ->label('Ime')
                        ->required(),
                    Forms\Components\TextInput::make('last_name')
                        ->label('Prezime')
                        ->required(),
                    Forms\Components\TextInput::make('email')
                        ->email(),
                    Forms\Components\TextInput::make('phone')
                        ->tel(),
                    Forms\Components\Select::make('preferred_language')
                        ->label('Preferirani jezik')
                        ->options([
                            'bs' => 'Bosanski',
                            'sr' => 'Srpski',
                            'sr-Cyrl' => 'Srpski (ćirilica)',
                            'hr' => 'Hrvatski',
                            'sl' => 'Slovenački',
                            'mk' => 'Makedonski',
                            'en' => 'Engleski',
                        ])
                        ->default('bs'),
                ])->columns(2),

            Forms\Components\Section::make('Adresa')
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
                ])->columns(2),

            Forms\Components\Section::make('Identifikacija')
                ->schema([
                    Forms\Components\TextInput::make('tax_id')
                        ->label('JMBG/OIB/PIB')
                        ->placeholder('Za fizička/na pravna lica'),
                ])->columns(1),

            Forms\Components\Section::make('Postavke')
                ->schema([
                    Forms\Components\KeyValue::make('preferences')
                        ->label('Preferencije')
                        ->keyLabel('Ključ')
                        ->valueLabel('Vrijednost'),
                    Forms\Components\Toggle::make('marketing_opt_in')
                        ->label('Marketing pristanka')
                        ->default(false),
                    Forms\Components\Toggle::make('is_active')
                        ->label('Aktivan')
                        ->default(true),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('full_name')
                    ->label('Ime i prezime')
                    ->getStateUsing(fn (Owner $record) => $record->getFullName())
                    ->searchable(['first_name', 'last_name'])
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('email')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('phone')
                    ->label('Telefon')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('city')
                    ->label('Grad')
                    ->toggleable(),
                Tables\Columns\BadgeColumn::make('preferred_language')
                    ->label('Jezik')
                    ->colors([
                        'primary' => 'bs',
                        'info' => 'sr',
                        'warning' => 'sr-Cyrl',
                        'success' => 'hr',
                        'purple' => 'sl',
                        'pink' => 'mk',
                        'gray' => 'en',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'bs' => 'Bosanski',
                        'sr' => 'Srpski',
                        'sr-Cyrl' => 'Srpski (ćir.)',
                        'hr' => 'Hrvatski',
                        'sl' => 'Slovenački',
                        'mk' => 'Makedonski',
                        'en' => 'Engleski',
                        default => $state,
                    }),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktivan')
                    ->boolean(),
                Tables\Columns\TextColumn::make('animals_count')
                    ->label('Broj životinja')
                    ->counts('animals')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('preferred_language')
                    ->options([
                        'bs' => 'Bosanski',
                        'sr' => 'Srpski',
                        'sr-Cyrl' => 'Srpski (ćirilica)',
                        'hr' => 'Hrvatski',
                        'sl' => 'Slovenački',
                        'mk' => 'Makedonski',
                        'en' => 'Engleski',
                    ]),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Aktivan'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('last_name');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ViewAnimals::class,
            RelationManagers\ViewEncounters::class,
            RelationManagers\ViewInvoices::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOwners::route('/'),
            'create' => Pages\CreateOwner::route('/create'),
            'view' => Pages\ViewOwner::route('/{record}'),
            'edit' => Pages\EditOwner::route('/{record}/edit'),
        ];
    }
}
