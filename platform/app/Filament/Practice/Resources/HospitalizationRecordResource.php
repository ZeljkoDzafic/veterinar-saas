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
use App\Filament\Practice\Resources\HospitalizationRecordResource\Pages\ListHospitalizationRecords;
use App\Filament\Practice\Resources\HospitalizationRecordResource\Pages\CreateHospitalizationRecord;
use App\Filament\Practice\Resources\HospitalizationRecordResource\Pages\ViewHospitalizationRecord;
use App\Filament\Practice\Resources\HospitalizationRecordResource\Pages\EditHospitalizationRecord;
use App\Filament\Practice\Resources\HospitalizationRecordResource\Pages;
use App\Filament\Support\TranslatedResource;
use App\Models\HospitalizationRecord;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class HospitalizationRecordResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = HospitalizationRecord::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-building-office-2';

    protected static string | \UnitEnum | null $navigationGroup = 'Klinika';

    protected static ?int $navigationSort = 5;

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
                    Select::make('attending_vet_id')
                        ->label('Zaduženi veterinari')
                        ->relationship('attendingVet', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName())
                        ->required(),
                    Select::make('cage_id')
                        ->label('Kavez/Soba')
                        ->relationship('cage', 'name')
                        ->searchable()
                        ->preload(),
                ])->columns(2),

            Section::make('Razlog i plan liječenja')
                ->schema([
                    Textarea::make('admission_reason')
                        ->label('Razlog hospitalizacije')
                        ->rows(3),
                    KeyValue::make('treatment_plan')
                        ->label('Plan liječenja')
                        ->keyLabel('Dan/Parametar')
                        ->valueLabel('Opis'),
                    KeyValue::make('monitoring_schedule')
                        ->label('Raspored monitoriranja')
                        ->keyLabel('Parametar')
                        ->valueLabel('Frekvencija')
                        ->default(['vitals_every_h' => 4, 'fluid_check_every_h' => 2, 'medication_times' => '']),
                ])->columns(1),

            Section::make('Dnevni bilješke')
                ->schema([
                    KeyValue::make('daily_notes')
                        ->label('Dnevni napomene')
                        ->keyLabel('Datum')
                        ->valueLabel('S, O, A, P, Veterinar'),
                ])->columns(1),

            Section::make('Infuzijska terapija i ishrana')
                ->schema([
                    KeyValue::make('fluid_therapy')
                        ->label('Infuzijska terapija')
                        ->keyLabel('Datum')
                        ->valueLabel('Tip, volumen, brzina, aditivi'),
                    KeyValue::make('nutrition')
                        ->label('Ishrana')
                        ->keyLabel('Datum')
                        ->valueLabel('Tip, količina, ruta'),
                ])->columns(2),

            Section::make('Otpust')
                ->schema([
                    DateTimePicker::make('admitted_at')
                        ->label('Primljeno')
                        ->required(),
                    DateTimePicker::make('discharged_at')
                        ->label('Otpusteno'),
                    Select::make('discharge_status')
                        ->label('Status otpusta')
                        ->options([
                            'recovered' => 'Oporavljena',
                            'improved' => 'Poboljšana',
                            'stable' => 'Stabilna',
                            'transferred' => 'Prenesena',
                            'deceased' => 'Umrla',
                            'euthanized' => 'Eutanazirana',
                            'ama' => 'Na vlastiti zahtjev (AMA)',
                        ]),
                    Textarea::make('discharge_instructions')
                        ->label('Upute za otpust')
                        ->rows(4)
                        ->columnSpanFull(),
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
                TextColumn::make('attendingVet.getFullName')
                    ->label('Zaduženi vet')
                    ->searchable(),
                TextColumn::make('cage.name')
                    ->label('Kavez/Soba')
                    ->placeholder('—'),
                TextColumn::make('admitted_at')
                    ->label('Primljeno')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('discharged_at')
                    ->label('Otpusteno')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('U toku'),
                BadgeColumn::make('discharge_status')
                    ->label('Status otpusta')
                    ->colors([
                        'success' => 'recovered',
                        'info' => 'improved',
                        'primary' => 'stable',
                        'warning' => 'transferred',
                        'danger' => 'deceased',
                        'secondary' => 'euthanized',
                        'gray' => 'ama',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'recovered' => 'Oporavljena',
                        'improved' => 'Poboljšana',
                        'stable' => 'Stabilna',
                        'transferred' => 'Prenesena',
                        'deceased' => 'Umrla',
                        'euthanized' => 'Eutanazirana',
                        'ama' => 'AMA',
                        default => $state,
                    }),
            ])
            ->filters([
                SelectFilter::make('discharge_status')
                    ->options([
                        'recovered' => 'Oporavljena',
                        'improved' => 'Poboljšana',
                        'stable' => 'Stabilna',
                        'transferred' => 'Prenesena',
                        'deceased' => 'Umrla',
                        'euthanized' => 'Eutanazirana',
                        'ama' => 'AMA',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->defaultSort('admitted_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHospitalizationRecords::route('/'),
            'create' => CreateHospitalizationRecord::route('/create'),
            'view' => ViewHospitalizationRecord::route('/{record}'),
            'edit' => EditHospitalizationRecord::route('/{record}/edit'),
        ];
    }
}
