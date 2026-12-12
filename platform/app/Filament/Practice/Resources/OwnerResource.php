<?php

namespace App\Filament\Practice\Resources;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Filament\Practice\Resources\OwnerResource\RelationManagers\ViewAnimals;
use App\Filament\Practice\Resources\OwnerResource\RelationManagers\ViewEncounters;
use App\Filament\Practice\Resources\OwnerResource\RelationManagers\ViewInvoices;
use App\Filament\Practice\Resources\OwnerResource\Pages\ListOwners;
use App\Filament\Practice\Resources\OwnerResource\Pages\CreateOwner;
use App\Filament\Practice\Resources\OwnerResource\Pages\ViewOwner;
use App\Filament\Practice\Resources\OwnerResource\Pages\EditOwner;
use App\Filament\Practice\Resources\OwnerResource\Pages;
use App\Filament\Practice\Resources\OwnerResource\RelationManagers;
use App\Filament\Support\TranslatedResource;
use App\Models\Country;
use App\Models\Owner;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class OwnerResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Owner::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-user';

    protected static string | \UnitEnum | null $navigationGroup = 'Vlasnici i pacijenti';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Osobne informacije')
                ->schema([
                    TextInput::make('first_name')
                        ->label('Ime')
                        ->required(),
                    TextInput::make('last_name')
                        ->label('Prezime')
                        ->required(),
                    TextInput::make('email')
                        ->email(),
                    TextInput::make('phone')
                        ->tel(),
                    Select::make('preferred_language')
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

            Section::make('Adresa')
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
                ])->columns(2),

            Section::make('Identifikacija')
                ->schema([
                    TextInput::make('tax_id')
                        ->label('JMBG/OIB/PIB')
                        ->placeholder('Za fizička/na pravna lica'),
                ])->columns(1),

            Section::make('Postavke')
                ->schema([
                    KeyValue::make('preferences')
                        ->label('Preferencije')
                        ->keyLabel('Ključ')
                        ->valueLabel('Vrijednost'),
                    Toggle::make('marketing_opt_in')
                        ->label('Marketing pristanka')
                        ->default(false),
                    Toggle::make('is_active')
                        ->label('Aktivan')
                        ->default(true),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('full_name')
                    ->label('Ime i prezime')
                    ->getStateUsing(fn (Owner $record) => $record->getFullName())
                    ->searchable(['first_name', 'last_name'])
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('email')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('phone')
                    ->label('Telefon')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('city')
                    ->label('Grad')
                    ->toggleable(),
                BadgeColumn::make('preferred_language')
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
                IconColumn::make('is_active')
                    ->label('Aktivan')
                    ->boolean(),
                TextColumn::make('animals_count')
                    ->label('Broj životinja')
                    ->counts('animals')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('preferred_language')
                    ->options([
                        'bs' => 'Bosanski',
                        'sr' => 'Srpski',
                        'sr-Cyrl' => 'Srpski (ćirilica)',
                        'hr' => 'Hrvatski',
                        'sl' => 'Slovenački',
                        'mk' => 'Makedonski',
                        'en' => 'Engleski',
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
            ->defaultSort('last_name');
    }

    public static function getRelations(): array
    {
        return [
            ViewAnimals::class,
            ViewEncounters::class,
            ViewInvoices::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOwners::route('/'),
            'create' => CreateOwner::route('/create'),
            'view' => ViewOwner::route('/{record}'),
            'edit' => EditOwner::route('/{record}/edit'),
        ];
    }
}
