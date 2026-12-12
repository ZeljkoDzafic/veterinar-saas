<?php

namespace App\Filament\Practice\Resources;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\DateTimePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use App\Filament\Practice\Resources\AnesthesiaRecordResource\Pages\ListAnesthesiaRecords;
use App\Filament\Practice\Resources\AnesthesiaRecordResource\Pages\CreateAnesthesiaRecord;
use App\Filament\Practice\Resources\AnesthesiaRecordResource\Pages\ViewAnesthesiaRecord;
use App\Filament\Practice\Resources\AnesthesiaRecordResource\Pages\EditAnesthesiaRecord;
use App\Filament\Practice\Resources\AnesthesiaRecordResource\Pages;
use App\Filament\Support\TranslatedResource;
use App\Models\AnesthesiaRecord;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AnesthesiaRecordResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = AnesthesiaRecord::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-beaker';

    protected static string | \UnitEnum | null $navigationGroup = 'Klinika';

    protected static ?int $navigationSort = 3;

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
                    Select::make('anesthetist_id')
                        ->label('Anesteziolog')
                        ->relationship('anesthetist', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName())
                        ->required(),
                    Select::make('surgeon_id')
                        ->label('Kirurg')
                        ->relationship('surgeon', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName()),
                    Select::make('asa_class')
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

            Section::make('Anestezijski protokol')
                ->schema([
                    Textarea::make('premedication')
                        ->label('Premedikacija')
                        ->rows(3),
                    Textarea::make('induction')
                        ->label('Indukcija')
                        ->rows(3),
                    Textarea::make('maintenance')
                        ->label('Održavanje')
                        ->rows(3),
                ])->columns(1),

            Section::make('Ventilacija i monitoring')
                ->schema([
                    KeyValue::make('ventilation')
                        ->label('Ventilacija')
                        ->keyLabel('Parametar')
                        ->valueLabel('Vrijednost')
                        ->default(['mode' => '', 'tidal_volume' => '', 'rate' => '', 'fio2' => '', 'peep' => '']),
                    KeyValue::make('monitoring')
                        ->label('Monitoring')
                        ->keyLabel('Parametar')
                        ->valueLabel('Vrijednost')
                        ->default(['ecg' => '', 'spo2' => '', 'etco2' => '', 'nibp' => '', 'temp' => '', 'neuromuscular' => '']),
                ])->columns(2),

            Section::make('Primijenjeni lijekovi i tekućine')
                ->schema([
                    KeyValue::make('drugs_administered')
                        ->label('Primijenjeni lijekovi')
                        ->keyLabel('Lijek')
                        ->valueLabel('Doziranje, ruta, vrijeme, batch'),
                    KeyValue::make('fluids_administered')
                        ->label('Primijenjene tekućine')
                        ->keyLabel('Tip tekućine')
                        ->valueLabel('Volumen, brzina, aditivi'),
                ])->columns(2),

            Section::make('Komplikacije i oporavak')
                ->schema([
                    KeyValue::make('complications')
                        ->label('Komplikacije')
                        ->keyLabel('Vrijeme')
                        ->valueLabel('Opis'),
                    KeyValue::make('recovery')
                        ->label('Oporavak')
                        ->keyLabel('Parametar')
                        ->valueLabel('Vrijednost')
                        ->default(['score' => '', 'time_min' => '', 'complications' => '']),
                ])->columns(2),

            Section::make('Vremensko praćenje')
                ->schema([
                    DateTimePicker::make('started_at')
                        ->label('Početak anestezije')
                        ->required(),
                    DateTimePicker::make('ended_at')
                        ->label('Kraj anestezije'),
                ])->columns(2),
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
                TextColumn::make('anesthetist.getFullName')
                    ->label('Anesteziolog')
                    ->searchable(),
                BadgeColumn::make('asa_class')
                    ->label('ASA')
                    ->colors([
                        'success' => 'I',
                        'info' => 'II',
                        'warning' => 'III',
                        'danger' => 'IV',
                        'secondary' => 'V',
                        'dark' => 'VI',
                    ]),
                TextColumn::make('started_at')
                    ->label('Početak')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('ended_at')
                    ->label('Kraj')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('duration')
                    ->label('Trajanje (min)')
                    ->getStateUsing(fn (AnesthesiaRecord $record) => $record->getDurationMinutes() ?? '—'),
            ])
            ->filters([
                SelectFilter::make('asa_class')
                    ->options([
                        'I' => 'I',
                        'II' => 'II',
                        'III' => 'III',
                        'IV' => 'IV',
                        'V' => 'V',
                        'VI' => 'VI',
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
            'index' => ListAnesthesiaRecords::route('/'),
            'create' => CreateAnesthesiaRecord::route('/create'),
            'view' => ViewAnesthesiaRecord::route('/{record}'),
            'edit' => EditAnesthesiaRecord::route('/{record}/edit'),
        ];
    }
}
