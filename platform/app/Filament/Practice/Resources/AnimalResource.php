<?php

namespace App\Filament\Practice\Resources;

use App\Domain\Clinical\AnimalChartService;
use App\Filament\Practice\Resources\AnimalResource\Pages\CreateAnimal;
use App\Filament\Practice\Resources\AnimalResource\Pages\EditAnimal;
use App\Filament\Practice\Resources\AnimalResource\Pages\ListAnimals;
use App\Filament\Practice\Resources\AnimalResource\Pages\ViewAnimal;
use App\Filament\Practice\Resources\AnimalResource\RelationManagers\ViewAllergies;
use App\Filament\Practice\Resources\AnimalResource\RelationManagers\ViewAttachments;
use App\Filament\Practice\Resources\AnimalResource\RelationManagers\ViewEncounters;
use App\Filament\Practice\Resources\AnimalResource\RelationManagers\ViewWeights;
use App\Filament\Practice\Support\MicrochipNotices;
use App\Filament\Support\TranslatedResource;
use App\Models\Animal;
use App\Models\Breed;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AnimalResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Animal::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static string|\UnitEnum|null $navigationGroup = 'Vlasnici i pacijenti';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Osnovne informacije')
                ->schema([
                    Select::make('owner_id')
                        ->label('Vlasnik')
                        ->relationship('owner', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->first_name} {$record->last_name}")
                        ->required(),
                    TextInput::make('name')
                        ->label('Ime')
                        ->required(),
                    Select::make('species_id')
                        ->label('Vrsta')
                        ->relationship('species', 'code')
                        ->searchable()
                        ->preload()
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('breed_id', null)),
                    Select::make('breed_id')
                        ->label('Pasmina')
                        ->relationship('breed', 'code')
                        ->searchable()
                        ->preload()
                        ->options(function (Get $get) {
                            $speciesId = $get('species_id');
                            if (! $speciesId) {
                                return Breed::query()->pluck('code', 'id');
                            }

                            return Breed::where('species_id', $speciesId)->pluck('code', 'id');
                        }),
                ])->columns(2),

            Section::make('Detalji')
                ->schema([
                    Select::make('sex')
                        ->options([
                            'male' => 'Mušjak',
                            'female' => 'Ženka',
                            'neutered_male' => 'Kastriran mušjak',
                            'spayed_female' => 'Sterilizirana ženka',
                            'unknown' => 'Nepoznato',
                        ])
                        ->required(),
                    DatePicker::make('date_of_birth')
                        ->label('Datum rođenja'),
                    DatePicker::make('date_of_death')
                        ->label('Datum smrti'),
                    TextInput::make('microchip')
                        ->label('Mikročip (15 cifara)')
                        ->maxLength(50)
                        ->helperText(__('registry.duplicate.help'))
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, ?Animal $record) => MicrochipNotices::duplicateWarning(is_string($state) ? $state : null, $record?->id))
                        ->rules([fn (): Closure => function (string $attribute, $value, Closure $fail) {
                            if (filled($value) && AnimalChartService::normalizeMicrochip((string) $value) === null) {
                                $fail('Mikročip mora imati tačno 15 cifara (ISO 11784).');
                            }
                        }])
                        ->dehydrateStateUsing(fn ($state) => filled($state) ? (AnimalChartService::normalizeMicrochip((string) $state) ?? $state) : null),
                    TextInput::make('passport_number')
                        ->label('Broj pasoša'),
                    Select::make('status')
                        ->options([
                            'active' => 'Aktivna',
                            'inactive' => 'Neaktivna',
                            'deceased' => 'Umrla',
                            'transferred' => 'Prenesena',
                        ])
                        ->default('active'),
                ])->columns(2),

            Section::make('Fizičke karakteristike')
                ->schema([
                    TextInput::make('weight_kg')
                        ->label('Težina (kg)')
                        ->numeric()
                        ->step(0.1),
                    DatePicker::make('weight_date')
                        ->label('Datum mjerenja težine'),
                    TextInput::make('color')
                        ->label('Boja'),
                    KeyValue::make('markings')
                        ->label('Oznake')
                        ->keyLabel('Lokacija')
                        ->valueLabel('Opis'),
                    FileUpload::make('photos')
                        ->label('Fotografije')
                        ->multiple()
                        ->image()
                        ->directory('animals/photos'),
                ])->columns(2),

            Section::make('Medicinski podaci')
                ->schema([
                    Toggle::make('is_sterilized')
                        ->label('Sterilizirana/kastrirana'),
                    DatePicker::make('sterilized_at')
                        ->label('Datum sterilizacije/kastriranja'),
                    KeyValue::make('vital_ranges_override')
                        ->label('Pregled vitalnih vrijednosti')
                        ->keyLabel('Parametar')
                        ->valueLabel('Vrijednost (min,max)'),
                    KeyValue::make('medical_alerts')
                        ->label('Medicinski upozorenja')
                        ->keyLabel('Tip')
                        ->valueLabel('Opis'),
                    Textarea::make('notes')
                        ->label('Napomene')
                        ->columnSpanFull(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Ime')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('owner.full_name')
                    ->label('Vlasnik')
                    ->getStateUsing(fn (Animal $record) => $record->owner?->getFullName() ?? '—')
                    ->searchable(['first_name', 'last_name'])
                    ->toggleable(),
                TextColumn::make('species.code')
                    ->label('Vrsta')
                    ->badge()
                    ->color('info'),
                TextColumn::make('breed.code')
                    ->label('Pasmina')
                    ->toggleable(),
                TextColumn::make('sex')
                    ->label('Spol')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'male' => 'primary',
                        'female' => 'danger',
                        'neutered_male' => 'info',
                        'spayed_female' => 'success',
                        'unknown' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'male' => 'M',
                        'female' => 'Ž',
                        'neutered_male' => 'M (kastr.)',
                        'spayed_female' => 'Ž (ster.)',
                        'unknown' => '?',
                        default => $state,
                    }),
                TextColumn::make('age')
                    ->label('Starost')
                    ->getStateUsing(fn (Animal $record) => $record->getAge() ?? '—'),
                TextColumn::make('microchip')
                    ->label('Mikročip')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'gray',
                        'deceased' => 'danger',
                        'transferred' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Aktivna',
                        'inactive' => 'Neaktivna',
                        'deceased' => 'Umrla',
                        'transferred' => 'Prenesena',
                        default => $state,
                    }),
            ])
            ->filters([
                SelectFilter::make('species_id')
                    ->relationship('species', 'code'),
                SelectFilter::make('status')
                    ->options([
                        'active' => 'Aktivna',
                        'inactive' => 'Neaktivna',
                        'deceased' => 'Umrla',
                        'transferred' => 'Prenesena',
                    ]),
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
        return [
            ViewEncounters::class,
            ViewAllergies::class,
            ViewWeights::class,
            ViewAttachments::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAnimals::route('/'),
            'create' => CreateAnimal::route('/create'),
            'view' => ViewAnimal::route('/{record}'),
            'edit' => EditAnimal::route('/{record}/edit'),
        ];
    }
}
