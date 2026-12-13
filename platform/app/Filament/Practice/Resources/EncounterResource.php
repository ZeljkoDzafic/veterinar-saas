<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\EncounterResource\Pages\CreateEncounter;
use App\Filament\Practice\Resources\EncounterResource\Pages\EditEncounter;
use App\Filament\Practice\Resources\EncounterResource\Pages\ListEncounters;
use App\Filament\Practice\Resources\EncounterResource\Pages\ViewEncounter;
use App\Filament\Support\TranslatedResource;
use App\Models\Animal;
use App\Models\Appointment;
use App\Models\Encounter;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class EncounterResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Encounter::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-heart';

    protected static string|\UnitEnum|null $navigationGroup = 'Klinika';

    protected static ?int $navigationSort = 1;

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
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (Set $set) {
                            $set('animal_id', null);
                            $set('appointment_id', null);
                        }),
                    Select::make('animal_id')
                        ->label('Životinja')
                        ->options(fn (Get $get) => Animal::query()
                            ->when($get('owner_id'), fn ($q, $ownerId) => $q->where('owner_id', $ownerId))
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn ($a) => [$a->id => $a->name.' ('.($a->owner?->getFullName() ?? '-').')'])
                            ->all())
                        ->searchable()
                        ->preload()
                        ->required()
                        ->live(),
                    Select::make('type')
                        ->options([
                            'consultation' => 'Konsultacija',
                            'vaccination' => 'Vakcinacija',
                            'surgery' => 'Kirurgija',
                            'emergency' => 'Hitni slučaj',
                            'hospitalization' => 'Hospitalizacija',
                            'recheck' => 'Kontrola',
                            'telemedicine' => 'Telemedicina',
                            'euthanasia' => 'Eutanazija',
                        ])
                        ->required()
                        ->default('consultation'),
                    Select::make('status')
                        ->options([
                            'planned' => 'Planirano',
                            'in_progress' => 'U toku',
                            'completed' => 'Završeno',
                            'cancelled' => 'Otkazano',
                        ])
                        ->default('in_progress'),
                    DateTimePicker::make('started_at')
                        ->label('Početo')
                        ->default(now()),
                    DateTimePicker::make('ended_at')
                        ->label('Završeno'),
                ])->columns(2),

            Section::make('Resursi')
                ->schema([
                    Select::make('practitioner_id')
                        ->label('Veterinar')
                        ->relationship('practitioner', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName()),
                    Select::make('room_id')
                        ->label('Prostorija')
                        ->relationship('room', 'name')
                        ->searchable()
                        ->preload(),
                    Select::make('appointment_id')
                        ->label('Termin')
                        ->options(fn (Get $get) => Appointment::query()
                            ->when($get('owner_id'), fn ($q, $ownerId) => $q->where('owner_id', $ownerId))
                            ->when($get('animal_id'), fn ($q, $animalId) => $q->where('animal_id', $animalId))
                            ->latest('starts_at')
                            ->limit(50)
                            ->get()
                            ->mapWithKeys(fn ($a) => [$a->id => '#'.$a->id.' - '.($a->animal?->name ?? 'Životinja').' - '.optional($a->starts_at)->format('d.m.Y H:i')])
                            ->all())
                        ->searchable()
                        ->preload(),
                ])->columns(3),

            Section::make('Klinnički podaci')
                ->schema([
                    Textarea::make('chief_complaint')
                        ->label('Glavni razlog dolaska')
                        ->rows(3),
                    Textarea::make('history')
                        ->label('Anamneza')
                        ->rows(4),
                    KeyValue::make('vital_signs')
                        ->label('Vitalni znaci (snapshot)')
                        ->keyLabel('Parametar')
                        ->valueLabel('Vrijednost'),
                    KeyValue::make('triage')
                        ->label('Trijaža')
                        ->keyLabel('Polje')
                        ->valueLabel('Vrijednost'),
                    KeyValue::make('metadata')
                        ->label('Metapodaci')
                        ->keyLabel('Ključ')
                        ->valueLabel('Vrijednost'),
                ])->columns(1),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('animal.name')
                    ->label('Životinja')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('animal.owner.full_name')
                    ->label('Vlasnik')
                    ->getStateUsing(fn (Encounter $record) => $record->animal?->owner?->getFullName() ?? '—')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('type')
                    ->label('Tip')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'consultation' => 'primary',
                        'vaccination' => 'success',
                        'surgery' => 'danger',
                        'emergency' => 'warning',
                        'hospitalization' => 'info',
                        'recheck' => 'gray',
                        'telemedicine' => 'purple',
                        'euthanasia' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'consultation' => 'Konsultacija',
                        'vaccination' => 'Vakcinacija',
                        'surgery' => 'Kirurgija',
                        'emergency' => 'Hitni',
                        'hospitalization' => 'Hospitalizacija',
                        'recheck' => 'Kontrola',
                        'telemedicine' => 'Telemed.',
                        'euthanasia' => 'Eutanazija',
                        default => $state,
                    }),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'planned' => 'gray',
                        'in_progress' => 'primary',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'planned' => 'Planirano',
                        'in_progress' => 'U toku',
                        'completed' => 'Završeno',
                        'cancelled' => 'Otkazano',
                        default => $state,
                    }),
                TextColumn::make('started_at')
                    ->label('Početo')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('practitioner')
                    ->label('Veterinar')
                    ->getStateUsing(fn (Encounter $record) => $record->practitioner?->getFullName() ?? '—')
                    ->placeholder('—'),
                TextColumn::make('room.name')
                    ->label('Prostorija')
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options([
                        'consultation' => 'Konsultacija',
                        'vaccination' => 'Vakcinacija',
                        'surgery' => 'Kirurgija',
                        'emergency' => 'Hitni',
                        'hospitalization' => 'Hospitalizacija',
                    ]),
                SelectFilter::make('status')
                    ->options([
                        'planned' => 'Planirano',
                        'in_progress' => 'U toku',
                        'completed' => 'Završeno',
                        'cancelled' => 'Otkazano',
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
            ->defaultSort('started_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEncounters::route('/'),
            'create' => CreateEncounter::route('/create'),
            'view' => ViewEncounter::route('/{record}'),
            'edit' => EditEncounter::route('/{record}/edit'),
        ];
    }
}
