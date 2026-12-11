<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\AnesthesiaRecordResource\Pages;
use App\Filament\Support\TranslatedResource;
use App\Models\AnesthesiaRecord;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AnesthesiaRecordResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = AnesthesiaRecord::class;

    protected static ?string $navigationIcon = 'heroicon-o-beaker';

    protected static ?string $navigationGroup = 'Klinika';

    protected static ?int $navigationSort = 3;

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
                    Forms\Components\Select::make('anesthetist_id')
                        ->label('Anesteziolog')
                        ->relationship('anesthetist', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName())
                        ->required(),
                    Forms\Components\Select::make('surgeon_id')
                        ->label('Kirurg')
                        ->relationship('surgeon', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName()),
                    Forms\Components\Select::make('asa_class')
                        ->label('ASA klasa')
                        ->options([
                            'I' => 'I - Zdrav',
                            'II' => 'II - Blaga sistemska bolest',
                            'III' => 'III - Teška sistemska bolest',
                            'IV' => 'IV - Životno ugrožavajuća bolest',
                            'V' => 'V - Umiruća',
                            'VI' => 'VI - Mozdano mrtav',
                        ]),
                ])->columns(2),

            Forms\Components\Section::make('Anestezijski protokol')
                ->schema([
                    Forms\Components\Textarea::make('premedication')
                        ->label('Premedikacija')
                        ->rows(3),
                    Forms\Components\Textarea::make('induction')
                        ->label('Indukcija')
                        ->rows(3),
                    Forms\Components\Textarea::make('maintenance')
                        ->label('Održavanje')
                        ->rows(3),
                ])->columns(1),

            Forms\Components\Section::make('Ventilacija i monitoring')
                ->schema([
                    Forms\Components\KeyValue::make('ventilation')
                        ->label('Ventilacija')
                        ->keyLabel('Parametar')
                        ->valueLabel('Vrijednost')
                        ->default(['mode' => '', 'tidal_volume' => '', 'rate' => '', 'fio2' => '', 'peep' => '']),
                    Forms\Components\KeyValue::make('monitoring')
                        ->label('Monitoring')
                        ->keyLabel('Parametar')
                        ->valueLabel('Vrijednost')
                        ->default(['ecg' => '', 'spo2' => '', 'etco2' => '', 'nibp' => '', 'temp' => '', 'neuromuscular' => '']),
                ])->columns(2),

            Forms\Components\Section::make('Primijenjeni lijekovi i tekućine')
                ->schema([
                    Forms\Components\KeyValue::make('drugs_administered')
                        ->label('Primijenjeni lijekovi')
                        ->keyLabel('Lijek')
                        ->valueLabel('Doziranje, ruta, vrijeme, batch'),
                    Forms\Components\KeyValue::make('fluids_administered')
                        ->label('Primijenjene tekućine')
                        ->keyLabel('Tip tekućine')
                        ->valueLabel('Volumen, brzina, aditivi'),
                ])->columns(2),

            Forms\Components\Section::make('Komplikacije i oporavak')
                ->schema([
                    Forms\Components\KeyValue::make('complications')
                        ->label('Komplikacije')
                        ->keyLabel('Vrijeme')
                        ->valueLabel('Opis'),
                    Forms\Components\KeyValue::make('recovery')
                        ->label('Oporavak')
                        ->keyLabel('Parametar')
                        ->valueLabel('Vrijednost')
                        ->default(['score' => '', 'time_min' => '', 'complications' => '']),
                ])->columns(2),

            Forms\Components\Section::make('Vremensko praćenje')
                ->schema([
                    Forms\Components\DateTimePicker::make('started_at')
                        ->label('Početak anestezije')
                        ->required(),
                    Forms\Components\DateTimePicker::make('ended_at')
                        ->label('Kraj anestezije'),
                ])->columns(2),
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
                Tables\Columns\TextColumn::make('anesthetist.getFullName')
                    ->label('Anesteziolog')
                    ->searchable(),
                Tables\Columns\BadgeColumn::make('asa_class')
                    ->label('ASA')
                    ->colors([
                        'success' => 'I',
                        'info' => 'II',
                        'warning' => 'III',
                        'danger' => 'IV',
                        'secondary' => 'V',
                        'dark' => 'VI',
                    ]),
                Tables\Columns\TextColumn::make('started_at')
                    ->label('Početak')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('ended_at')
                    ->label('Kraj')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('duration')
                    ->label('Trajanje (min)')
                    ->getStateUsing(fn (AnesthesiaRecord $record) => $record->getDurationMinutes() ?? '—'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('asa_class')
                    ->options([
                        'I' => 'I',
                        'II' => 'II',
                        'III' => 'III',
                        'IV' => 'IV',
                        'V' => 'V',
                        'VI' => 'VI',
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
            'index' => Pages\ListAnesthesiaRecords::route('/'),
            'create' => Pages\CreateAnesthesiaRecord::route('/create'),
            'view' => Pages\ViewAnesthesiaRecord::route('/{record}'),
            'edit' => Pages\EditAnesthesiaRecord::route('/{record}/edit'),
        ];
    }
}
