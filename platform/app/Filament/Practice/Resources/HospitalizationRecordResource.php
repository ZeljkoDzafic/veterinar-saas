<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\HospitalizationRecordResource\Pages;
use App\Filament\Support\TranslatedResource;
use App\Models\HospitalizationRecord;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class HospitalizationRecordResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = HospitalizationRecord::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'Klinika';

    protected static ?int $navigationSort = 5;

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
                    Forms\Components\Select::make('attending_vet_id')
                        ->label('Zaduženi veterinari')
                        ->relationship('attendingVet', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName())
                        ->required(),
                    Forms\Components\Select::make('cage_id')
                        ->label('Kavez/Soba')
                        ->relationship('cage', 'name')
                        ->searchable()
                        ->preload(),
                ])->columns(2),

            Forms\Components\Section::make('Razlog i plan liječenja')
                ->schema([
                    Forms\Components\Textarea::make('admission_reason')
                        ->label('Razlog hospitalizacije')
                        ->rows(3),
                    Forms\Components\KeyValue::make('treatment_plan')
                        ->label('Plan liječenja')
                        ->keyLabel('Dan/Parametar')
                        ->valueLabel('Opis'),
                    Forms\Components\KeyValue::make('monitoring_schedule')
                        ->label('Raspored monitoriranja')
                        ->keyLabel('Parametar')
                        ->valueLabel('Frekvencija')
                        ->default(['vitals_every_h' => 4, 'fluid_check_every_h' => 2, 'medication_times' => '']),
                ])->columns(1),

            Forms\Components\Section::make('Dnevni bilješke')
                ->schema([
                    Forms\Components\KeyValue::make('daily_notes')
                        ->label('Dnevni napomene')
                        ->keyLabel('Datum')
                        ->valueLabel('S, O, A, P, Veterinar'),
                ])->columns(1),

            Forms\Components\Section::make('Infuzijska terapija i ishrana')
                ->schema([
                    Forms\Components\KeyValue::make('fluid_therapy')
                        ->label('Infuzijska terapija')
                        ->keyLabel('Datum')
                        ->valueLabel('Tip, volumen, brzina, aditivi'),
                    Forms\Components\KeyValue::make('nutrition')
                        ->label('Ishrana')
                        ->keyLabel('Datum')
                        ->valueLabel('Tip, količina, ruta'),
                ])->columns(2),

            Forms\Components\Section::make('Otpust')
                ->schema([
                    Forms\Components\DateTimePicker::make('admitted_at')
                        ->label('Primljeno')
                        ->required(),
                    Forms\Components\DateTimePicker::make('discharged_at')
                        ->label('Otpusteno'),
                    Forms\Components\Select::make('discharge_status')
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
                    Forms\Components\Textarea::make('discharge_instructions')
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
                Tables\Columns\TextColumn::make('animal.name')
                    ->label('Životinja')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('attendingVet.getFullName')
                    ->label('Zaduženi vet')
                    ->searchable(),
                Tables\Columns\TextColumn::make('cage.name')
                    ->label('Kavez/Soba')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('admitted_at')
                    ->label('Primljeno')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('discharged_at')
                    ->label('Otpusteno')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('U toku'),
                Tables\Columns\BadgeColumn::make('discharge_status')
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
                Tables\Filters\SelectFilter::make('discharge_status')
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
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->defaultSort('admitted_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListHospitalizationRecords::route('/'),
            'create' => Pages\CreateHospitalizationRecord::route('/create'),
            'view' => Pages\ViewHospitalizationRecord::route('/{record}'),
            'edit' => Pages\EditHospitalizationRecord::route('/{record}/edit'),
        ];
    }
}
