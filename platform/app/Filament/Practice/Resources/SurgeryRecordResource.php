<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\SurgeryRecordResource\Pages;
use App\Filament\Support\TranslatedResource;
use App\Models\SurgeryRecord;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SurgeryRecordResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = SurgeryRecord::class;

    protected static ?string $navigationIcon = 'heroicon-o-scissors';

    protected static ?string $navigationGroup = 'Klinika';

    protected static ?int $navigationSort = 4;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Osnovne informacije')
                ->schema([
                    Forms\Components\Select::make('clinical_record_id')
                        ->label('Klinički zapis')
                        ->relationship('clinicalRecord', 'id')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Forms\Components\Select::make('animal_id')
                        ->label('Životinja')
                        ->relationship('animal', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Forms\Components\Select::make('surgeon_id')
                        ->label('Kirurg')
                        ->relationship('surgeon', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName())
                        ->required(),
                    Forms\Components\Select::make('assistant_id')
                        ->label('Asistent')
                        ->relationship('assistant', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName()),
                    Forms\Components\Select::make('anesthetist_id')
                        ->label('Anesteziolog')
                        ->relationship('anesthetist', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName()),
                ])->columns(2),

            Forms\Components\Section::make('Kirurški Eingriff')
                ->schema([
                    Forms\Components\TextInput::make('procedure_name')
                        ->label('Naziv procedura')
                        ->required(),
                    Forms\Components\TextInput::make('procedure_code')
                        ->label('Šifra procedura (ICD-10-PCS)'),
                    Forms\Components\Select::make('wound_class')
                        ->label('Klasa rane')
                        ->options([
                            'clean' => 'Čista',
                            'clean_contaminated' => 'Čista-kontaminirana',
                            'contaminated' => 'Kontaminirana',
                            'dirty' => 'Prljava/zagađena',
                        ]),
                ])->columns(2),

            Forms\Components\Section::make('Klinički detalji')
                ->schema([
                    Forms\Components\Textarea::make('indication')
                        ->label('Indikacija')
                        ->rows(3),
                    Forms\Components\Textarea::make('description')
                        ->label('Opis operacije')
                        ->rows(4),
                    Forms\Components\Textarea::make('findings')
                        ->label('Nalazi')
                        ->rows(3),
                    Forms\Components\Textarea::make('complications')
                        ->label('Komplikacije')
                        ->rows(3),
                ])->columns(1),

            Forms\Components\Section::make('Uzorci i implantati')
                ->schema([
                    Forms\Components\KeyValue::make('specimens')
                        ->label('Uzorci za patohistologiju')
                        ->keyLabel('Uzorak')
                        ->valueLabel('Opis'),
                    Forms\Components\KeyValue::make('implants')
                        ->label('Implantati')
                        ->keyLabel('Implantat')
                        ->valueLabel('Opis, serijski broj, batch'),
                ])->columns(2),

            Forms\Components\Section::make('Lijekovi i vrijeme')
                ->schema([
                    Forms\Components\KeyValue::make('drugs_administered')
                        ->label('Primijenjeni lijekovi intraoperativno')
                        ->keyLabel('Lijek')
                        ->valueLabel('Doziranje, ruta, vrijeme'),
                    Forms\Components\DateTimePicker::make('started_at')
                        ->label('Početak operacije')
                        ->required(),
                    Forms\Components\DateTimePicker::make('ended_at')
                        ->label('Kraj operacije'),
                    Forms\Components\TextInput::make('duration_minutes')
                        ->label('Trajanje (minute)')
                        ->numeric()
                        ->disabled(),
                ])->columns(3),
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
                Tables\Columns\TextColumn::make('procedure_name')
                    ->label('Procedura')
                    ->searchable()
                    ->limit(50),
                Tables\Columns\TextColumn::make('surgeon.getFullName')
                    ->label('Kirurg')
                    ->searchable(),
                Tables\Columns\BadgeColumn::make('wound_class')
                    ->label('Klasa rane')
                    ->colors([
                        'success' => 'clean',
                        'info' => 'clean_contaminated',
                        'warning' => 'contaminated',
                        'danger' => 'dirty',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'clean' => 'Čista',
                        'clean_contaminated' => 'Čista-kont.',
                        'contaminated' => 'Kontaminirana',
                        'dirty' => 'Prljava',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('started_at')
                    ->label('Početak')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('duration_minutes')
                    ->label('Trajanje (min)')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('wound_class')
                    ->options([
                        'clean' => 'Čista',
                        'clean_contaminated' => 'Čista-kontaminirana',
                        'contaminated' => 'Kontaminirana',
                        'dirty' => 'Prljava',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->defaultSort('started_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSurgeryRecords::route('/'),
            'create' => Pages\CreateSurgeryRecord::route('/create'),
            'view' => Pages\ViewSurgeryRecord::route('/{record}'),
            'edit' => Pages\EditSurgeryRecord::route('/{record}/edit'),
        ];
    }
}
