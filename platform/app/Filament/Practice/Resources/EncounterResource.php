<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\EncounterResource\Pages;
use App\Filament\Support\TranslatedResource;
use App\Models\Animal;
use App\Models\Appointment;
use App\Models\Encounter;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class EncounterResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Encounter::class;

    protected static ?string $navigationIcon = 'heroicon-o-heart';

    protected static ?string $navigationGroup = 'Klinika';

    protected static ?int $navigationSort = 1;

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
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (Forms\Set $set) {
                            $set('animal_id', null);
                            $set('appointment_id', null);
                        }),
                    Forms\Components\Select::make('animal_id')
                        ->label('Životinja')
                        ->options(fn (Forms\Get $get) => Animal::query()
                            ->when($get('owner_id'), fn ($q, $ownerId) => $q->where('owner_id', $ownerId))
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn ($a) => [$a->id => $a->name.' ('.($a->owner?->getFullName() ?? '-').')'])
                            ->all())
                        ->searchable()
                        ->preload()
                        ->required()
                        ->live(),
                    Forms\Components\Select::make('type')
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
                    Forms\Components\Select::make('status')
                        ->options([
                            'planned' => 'Planirano',
                            'in_progress' => 'U toku',
                            'completed' => 'Završeno',
                            'cancelled' => 'Otkazano',
                        ])
                        ->default('in_progress'),
                    Forms\Components\DateTimePicker::make('started_at')
                        ->label('Početo')
                        ->default(now()),
                    Forms\Components\DateTimePicker::make('ended_at')
                        ->label('Završeno'),
                ])->columns(2),

            Forms\Components\Section::make('Resursi')
                ->schema([
                    Forms\Components\Select::make('practitioner_id')
                        ->label('Veterinar')
                        ->relationship('practitioner', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName()),
                    Forms\Components\Select::make('room_id')
                        ->label('Prostorija')
                        ->relationship('room', 'name')
                        ->searchable()
                        ->preload(),
                    Forms\Components\Select::make('appointment_id')
                        ->label('Termin')
                        ->options(fn (Forms\Get $get) => Appointment::query()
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

            Forms\Components\Section::make('Klinnički podaci')
                ->schema([
                    Forms\Components\Textarea::make('chief_complaint')
                        ->label('Glavni razlog dolaska')
                        ->rows(3),
                    Forms\Components\Textarea::make('history')
                        ->label('Anamneza')
                        ->rows(4),
                    Forms\Components\KeyValue::make('vital_signs')
                        ->label('Vitalni znaci (snapshot)')
                        ->keyLabel('Parametar')
                        ->valueLabel('Vrijednost'),
                    Forms\Components\KeyValue::make('triage')
                        ->label('Trijaža')
                        ->keyLabel('Polje')
                        ->valueLabel('Vrijednost'),
                    Forms\Components\KeyValue::make('metadata')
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
                Tables\Columns\TextColumn::make('animal.name')
                    ->label('Životinja')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('animal.owner.full_name')
                    ->label('Vlasnik')
                    ->getStateUsing(fn (Encounter $record) => $record->animal?->owner?->getFullName() ?? '—')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\BadgeColumn::make('type')
                    ->label('Tip')
                    ->colors([
                        'primary' => 'consultation',
                        'success' => 'vaccination',
                        'danger' => 'surgery',
                        'warning' => 'emergency',
                        'info' => 'hospitalization',
                        'gray' => 'recheck',
                        'purple' => 'telemedicine',
                        'secondary' => 'euthanasia',
                    ])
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
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'gray' => 'planned',
                        'primary' => 'in_progress',
                        'success' => 'completed',
                        'danger' => 'cancelled',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'planned' => 'Planirano',
                        'in_progress' => 'U toku',
                        'completed' => 'Završeno',
                        'cancelled' => 'Otkazano',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('started_at')
                    ->label('Početo')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('practitioner')
                    ->label('Veterinar')
                    ->getStateUsing(fn (Encounter $record) => $record->practitioner?->getFullName() ?? '—')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('room.name')
                    ->label('Prostorija')
                    ->placeholder('—'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'consultation' => 'Konsultacija',
                        'vaccination' => 'Vakcinacija',
                        'surgery' => 'Kirurgija',
                        'emergency' => 'Hitni',
                        'hospitalization' => 'Hospitalizacija',
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'planned' => 'Planirano',
                        'in_progress' => 'U toku',
                        'completed' => 'Završeno',
                        'cancelled' => 'Otkazano',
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
            ->defaultSort('started_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEncounters::route('/'),
            'create' => Pages\CreateEncounter::route('/create'),
            'view' => Pages\ViewEncounter::route('/{record}'),
            'edit' => Pages\EditEncounter::route('/{record}/edit'),
        ];
    }
}
