<?php

namespace App\Filament\Practice\Resources;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Filament\Practice\Resources\VaccinationResource\Pages\ListVaccinations;
use App\Filament\Practice\Resources\VaccinationResource\Pages\CreateVaccination;
use App\Filament\Practice\Resources\VaccinationResource\Pages\ViewVaccination;
use App\Filament\Practice\Resources\VaccinationResource\Pages\EditVaccination;
use App\Filament\Practice\Resources\VaccinationResource\Pages;
use App\Filament\Support\TranslatedResource;
use App\Models\Vaccination;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class VaccinationResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Vaccination::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-shield-check';

    protected static string | \UnitEnum | null $navigationGroup = 'Preventivna zaštita';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Osnovne informacije')
                ->schema([
                    Select::make('animal_id')
                        ->label('Životinja')
                        ->relationship('animal', 'name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->name} ({$record->owner?->getFullName()})")
                        ->required(),
                    Select::make('vaccine_id')
                        ->label('Vakcina')
                        ->relationship('vaccine', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('batch_id')
                        ->label('Batch')
                        ->relationship('batch', 'batch_number')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->batch_number} (istek: {$record->expiry_date?->format('d.m.Y')})"),
                    Select::make('administered_by')
                        ->label('Primijenio/la')
                        ->relationship('administrator', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName())
                        ->required(),
                    DateTimePicker::make('administered_at')
                        ->label('Vrijeme primjene')
                        ->required()
                        ->default(now()),
                ])->columns(2),

            Section::make('Detalji primjene')
                ->schema([
                    Select::make('route')
                        ->options([
                            'SC' => 'SC (subkutano)',
                            'IM' => 'IM (intramuskularno)',
                            'IN' => 'IN (intranasalno)',
                            'ORAL' => 'ORAL (oralno)',
                        ])
                        ->required(),
                    TextInput::make('site')
                        ->label('Mjesto injekcije')
                        ->placeholder('npr. levo rame, desno rame...'),
                    TextInput::make('dose_given')
                        ->label('Primijenjena doza')
                        ->numeric()
                        ->step(0.001),
                    TextInput::make('dose_unit')
                        ->label('Jedinica')
                        ->placeholder('ml, mg...'),
                    Toggle::make('is_booster')
                        ->label('Ponovni doza (booster)')
                        ->default(false),
                ])->columns(3),

            Section::make('Certifikat i sljedeća vakcinacija')
                ->schema([
                    TextInput::make('certificate_number')
                        ->label('Broj certifikata')
                        ->placeholder('Generira se automatski'),
                    DatePicker::make('next_due_at')
                        ->label('Sljedeća vakcinacija')
                        ->placeholder('Izračunava se automatski'),
                    KeyValue::make('certificate_data')
                        ->label('Podaci certifikata')
                        ->keyLabel('Polje')
                        ->valueLabel('Vrijednost'),
                    TextInput::make('certificate_qr_hash')
                        ->label('QR hash')
                        ->placeholder('Generira se automatski'),
                ])->columns(2),

            Section::make('Napomene')
                ->schema([
                    Textarea::make('adverse_reaction')
                        ->label('Nepočeljna reakcija')
                        ->rows(3),
                    Textarea::make('notes')
                        ->label('Napomene')
                        ->rows(3),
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
                TextColumn::make('animal.owner.full_name')
                    ->label('Vlasnik')
                    ->getStateUsing(fn (Vaccination $record) => $record->animal?->owner?->getFullName() ?? '—')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('vaccine.name')
                    ->label('Vakcina')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('batch.batch_number')
                    ->label('Batch')
                    ->searchable()
                    ->toggleable(),
                BadgeColumn::make('route')
                    ->colors([
                        'primary' => 'SC',
                        'info' => 'IM',
                        'success' => 'IN',
                        'warning' => 'ORAL',
                    ]),
                TextColumn::make('administered_at')
                    ->label('Primijenjeno')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('next_due_at')
                    ->label('Sljedeća')
                    ->date()
                    ->sortable()
                    ->color(fn (Vaccination $record) => $record->isDue() ? 'danger' : ($record->getDaysUntilDue() !== null && $record->getDaysUntilDue() <= 7 ? 'warning' : 'success')),
                IconColumn::make('is_booster')
                    ->label('Booster')
                    ->boolean(),
                TextColumn::make('certificate_number')
                    ->label('Certifikat')
                    ->searchable()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('vaccine_id')
                    ->relationship('vaccine', 'name'),
                TernaryFilter::make('is_booster')
                    ->label('Booster'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('generate_certificate')
                    ->label('Generiraj certifikat')
                    ->icon('heroicon-o-document-text')
                    ->color('success')
                    ->visible(fn (Vaccination $record) => ! $record->certificate_number)
                    ->action(fn (Vaccination $record) => $record->update([
                        'certificate_number' => $record->generateCertificateNumber(),
                        'certificate_data' => $record->generateCertificateData(),
                        'certificate_qr_hash' => hash('sha256', $record->generateCertificateNumber()),
                    ])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('administered_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVaccinations::route('/'),
            'create' => CreateVaccination::route('/create'),
            'view' => ViewVaccination::route('/{record}'),
            'edit' => EditVaccination::route('/{record}/edit'),
        ];
    }
}
