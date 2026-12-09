<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\EncounterResource\Pages;
use App\Models\Encounter;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class EncounterResource extends Resource
{
    protected static ?string $model = Encounter::class;

    protected static ?string $navigationIcon = 'heroicon-o-stethoscope';

    protected static ?string $navigationGroup = 'Klinika';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Osnovne informacije')
                ->schema([
                    Forms\Components\Select::make('animal_id')
                        ->label('Životinja')
                        ->relationship('animal', 'name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->name} ({$record->owner?->getFullName()})")
                        ->required(),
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
                        ->required(),
                    Forms\Components\Select::make('status')
                        ->options([
                            'planned' => 'Planirano',
                            'in_progress' => 'U toku',
                            'completed' => 'Završeno',
                            'cancelled' => 'Otkazano',
                        ])
                        ->default('planned'),
                    Forms\Components\DateTimePicker::make('started_at')
                        ->label('Početo'),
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
                        ->relationship('appointment', 'id')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "Termin #{$record->id} - {$record->animal?->name}"),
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
                Tables\Columns\TextColumn::make('practitioner.getFullName')
                    ->label('Veterinar')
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
