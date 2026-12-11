<?php

namespace App\Filament\Practice\Resources;

use App\Domain\Clinical\AnimalChartService;
use App\Filament\Practice\Resources\AnimalResource\Pages;
use App\Filament\Practice\Resources\AnimalResource\RelationManagers\ViewAllergies;
use App\Filament\Practice\Resources\AnimalResource\RelationManagers\ViewEncounters;
use App\Filament\Practice\Resources\AnimalResource\RelationManagers\ViewWeights;
use App\Filament\Support\TranslatedResource;
use App\Models\Animal;
use App\Models\Breed;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AnimalResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Animal::class;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationGroup = 'Vlasnici i pacijenti';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Osnovne informacije')
                ->schema([
                    Forms\Components\Select::make('owner_id')
                        ->label('Vlasnik')
                        ->relationship('owner', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->first_name} {$record->last_name}")
                        ->required(),
                    Forms\Components\TextInput::make('name')
                        ->label('Ime')
                        ->required(),
                    Forms\Components\Select::make('species_id')
                        ->label('Vrsta')
                        ->relationship('species', 'code')
                        ->searchable()
                        ->preload()
                        ->required()
                        ->reactive()
                        ->afterStateUpdated(fn (Forms\Set $set) => $set('breed_id', null)),
                    Forms\Components\Select::make('breed_id')
                        ->label('Pasmina')
                        ->relationship('breed', 'code')
                        ->searchable()
                        ->preload()
                        ->options(function (Forms\Get $get) {
                            $speciesId = $get('species_id');
                            if (! $speciesId) {
                                return Breed::query()->pluck('code', 'id');
                            }

                            return Breed::where('species_id', $speciesId)->pluck('code', 'id');
                        }),
                ])->columns(2),

            Forms\Components\Section::make('Detalji')
                ->schema([
                    Forms\Components\Select::make('sex')
                        ->options([
                            'male' => 'Mušjak',
                            'female' => 'Ženka',
                            'neutered_male' => 'Kastriran mušjak',
                            'spayed_female' => 'Sterilizirana ženka',
                            'unknown' => 'Nepoznato',
                        ])
                        ->required(),
                    Forms\Components\DatePicker::make('date_of_birth')
                        ->label('Datum rođenja'),
                    Forms\Components\DatePicker::make('date_of_death')
                        ->label('Datum smrti'),
                    Forms\Components\TextInput::make('microchip')
                        ->label('Mikročip (15 cifara)')
                        ->maxLength(50)
                        ->rules([fn (): \Closure => function (string $attribute, $value, \Closure $fail) {
                            if (filled($value) && AnimalChartService::normalizeMicrochip((string) $value) === null) {
                                $fail('Mikročip mora imati tačno 15 cifara (ISO 11784).');
                            }
                        }])
                        ->dehydrateStateUsing(fn ($state) => filled($state) ? (AnimalChartService::normalizeMicrochip((string) $state) ?? $state) : null),
                    Forms\Components\TextInput::make('passport_number')
                        ->label('Broj pasoša'),
                    Forms\Components\Select::make('status')
                        ->options([
                            'active' => 'Aktivna',
                            'inactive' => 'Neaktivna',
                            'deceased' => 'Umrla',
                            'transferred' => 'Prenesena',
                        ])
                        ->default('active'),
                ])->columns(2),

            Forms\Components\Section::make('Fizičke karakteristike')
                ->schema([
                    Forms\Components\TextInput::make('weight_kg')
                        ->label('Težina (kg)')
                        ->numeric()
                        ->step(0.1),
                    Forms\Components\DatePicker::make('weight_date')
                        ->label('Datum mjerenja težine'),
                    Forms\Components\TextInput::make('color')
                        ->label('Boja'),
                    Forms\Components\KeyValue::make('markings')
                        ->label('Oznake')
                        ->keyLabel('Lokacija')
                        ->valueLabel('Opis'),
                    Forms\Components\FileUpload::make('photos')
                        ->label('Fotografije')
                        ->multiple()
                        ->image()
                        ->directory('animals/photos'),
                ])->columns(2),

            Forms\Components\Section::make('Medicinski podaci')
                ->schema([
                    Forms\Components\Toggle::make('is_sterilized')
                        ->label('Sterilizirana/kastrirana'),
                    Forms\Components\DatePicker::make('sterilized_at')
                        ->label('Datum sterilizacije/kastriranja'),
                    Forms\Components\KeyValue::make('vital_ranges_override')
                        ->label('Pregled vitalnih vrijednosti')
                        ->keyLabel('Parametar')
                        ->valueLabel('Vrijednost (min,max)'),
                    Forms\Components\KeyValue::make('medical_alerts')
                        ->label('Medicinski upozorenja')
                        ->keyLabel('Tip')
                        ->valueLabel('Opis'),
                    Forms\Components\Textarea::make('notes')
                        ->label('Napomene')
                        ->columnSpanFull(),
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
                Tables\Columns\TextColumn::make('owner.full_name')
                    ->label('Vlasnik')
                    ->getStateUsing(fn (Animal $record) => $record->owner?->getFullName() ?? '—')
                    ->searchable(['first_name', 'last_name'])
                    ->toggleable(),
                Tables\Columns\TextColumn::make('species.code')
                    ->label('Vrsta')
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('breed.code')
                    ->label('Pasmina')
                    ->toggleable(),
                Tables\Columns\BadgeColumn::make('sex')
                    ->colors([
                        'primary' => 'male',
                        'danger' => 'female',
                        'info' => 'neutered_male',
                        'success' => 'spayed_female',
                        'gray' => 'unknown',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'male' => 'M',
                        'female' => 'Ž',
                        'neutered_male' => 'M (kastr.)',
                        'spayed_female' => 'Ž (ster.)',
                        'unknown' => '?',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('age')
                    ->label('Starost')
                    ->getStateUsing(fn (Animal $record) => $record->getAge() ?? '—'),
                Tables\Columns\TextColumn::make('microchip')
                    ->label('Mikročip')
                    ->searchable()
                    ->placeholder('—'),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'success' => 'active',
                        'gray' => 'inactive',
                        'danger' => 'deceased',
                        'warning' => 'transferred',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Aktivna',
                        'inactive' => 'Neaktivna',
                        'deceased' => 'Umrla',
                        'transferred' => 'Prenesena',
                        default => $state,
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('species_id')
                    ->relationship('species', 'code'),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Aktivna',
                        'inactive' => 'Neaktivna',
                        'deceased' => 'Umrla',
                        'transferred' => 'Prenesena',
                    ]),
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
            ->defaultSort('name');
    }

    public static function getRelations(): array
    {
        return [
            ViewEncounters::class,
            ViewAllergies::class,
            ViewWeights::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAnimals::route('/'),
            'create' => Pages\CreateAnimal::route('/create'),
            'view' => Pages\ViewAnimal::route('/{record}'),
            'edit' => Pages\EditAnimal::route('/{record}/edit'),
        ];
    }
}
