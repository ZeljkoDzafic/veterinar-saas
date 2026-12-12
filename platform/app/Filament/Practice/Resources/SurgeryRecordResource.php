<?php

namespace App\Filament\Practice\Resources;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\DateTimePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use App\Filament\Practice\Resources\SurgeryRecordResource\Pages\ListSurgeryRecords;
use App\Filament\Practice\Resources\SurgeryRecordResource\Pages\CreateSurgeryRecord;
use App\Filament\Practice\Resources\SurgeryRecordResource\Pages\ViewSurgeryRecord;
use App\Filament\Practice\Resources\SurgeryRecordResource\Pages\EditSurgeryRecord;
use App\Filament\Practice\Resources\SurgeryRecordResource\Pages;
use App\Filament\Support\TranslatedResource;
use App\Models\SurgeryRecord;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SurgeryRecordResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = SurgeryRecord::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-scissors';

    protected static string | \UnitEnum | null $navigationGroup = 'Klinika';

    protected static ?int $navigationSort = 4;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Osnovne informacije')
                ->schema([
                    Select::make('clinical_record_id')
                        ->label('Klinički zapis')
                        ->relationship('clinicalRecord', 'id')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('animal_id')
                        ->label('Životinja')
                        ->relationship('animal', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('surgeon_id')
                        ->label('Kirurg')
                        ->relationship('surgeon', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName())
                        ->required(),
                    Select::make('assistant_id')
                        ->label('Asistent')
                        ->relationship('assistant', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName()),
                    Select::make('anesthetist_id')
                        ->label('Anesteziolog')
                        ->relationship('anesthetist', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName()),
                ])->columns(2),

            Section::make('Kirurški Eingriff')
                ->schema([
                    TextInput::make('procedure_name')
                        ->label('Naziv procedura')
                        ->required(),
                    TextInput::make('procedure_code')
                        ->label('Šifra procedura (ICD-10-PCS)'),
                    Select::make('wound_class')
                        ->label('Klasa rane')
                        ->options([
                            'clean' => 'Čista',
                            'clean_contaminated' => 'Čista-kontaminirana',
                            'contaminated' => 'Kontaminirana',
                            'dirty' => 'Prljava/zagađena',
                        ]),
                ])->columns(2),

            Section::make('Klinički detalji')
                ->schema([
                    Textarea::make('indication')
                        ->label('Indikacija')
                        ->rows(3),
                    Textarea::make('description')
                        ->label('Opis operacije')
                        ->rows(4),
                    Textarea::make('findings')
                        ->label('Nalazi')
                        ->rows(3),
                    Textarea::make('complications')
                        ->label('Komplikacije')
                        ->rows(3),
                ])->columns(1),

            Section::make('Uzorci i implantati')
                ->schema([
                    KeyValue::make('specimens')
                        ->label('Uzorci za patohistologiju')
                        ->keyLabel('Uzorak')
                        ->valueLabel('Opis'),
                    KeyValue::make('implants')
                        ->label('Implantati')
                        ->keyLabel('Implantat')
                        ->valueLabel('Opis, serijski broj, batch'),
                ])->columns(2),

            Section::make('Lijekovi i vrijeme')
                ->schema([
                    KeyValue::make('drugs_administered')
                        ->label('Primijenjeni lijekovi intraoperativno')
                        ->keyLabel('Lijek')
                        ->valueLabel('Doziranje, ruta, vrijeme'),
                    DateTimePicker::make('started_at')
                        ->label('Početak operacije')
                        ->required(),
                    DateTimePicker::make('ended_at')
                        ->label('Kraj operacije'),
                    TextInput::make('duration_minutes')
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
                TextColumn::make('animal.name')
                    ->label('Životinja')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('procedure_name')
                    ->label('Procedura')
                    ->searchable()
                    ->limit(50),
                TextColumn::make('surgeon.getFullName')
                    ->label('Kirurg')
                    ->searchable(),
                BadgeColumn::make('wound_class')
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
                TextColumn::make('started_at')
                    ->label('Početak')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('duration_minutes')
                    ->label('Trajanje (min)')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('wound_class')
                    ->options([
                        'clean' => 'Čista',
                        'clean_contaminated' => 'Čista-kontaminirana',
                        'contaminated' => 'Kontaminirana',
                        'dirty' => 'Prljava',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->defaultSort('started_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSurgeryRecords::route('/'),
            'create' => CreateSurgeryRecord::route('/create'),
            'view' => ViewSurgeryRecord::route('/{record}'),
            'edit' => EditSurgeryRecord::route('/{record}/edit'),
        ];
    }
}
