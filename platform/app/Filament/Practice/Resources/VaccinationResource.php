<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\VaccinationResource\Pages;
use App\Filament\Support\TranslatedResource;
use App\Models\Vaccination;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class VaccinationResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Vaccination::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationGroup = 'Preventivna zaštita';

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
                    Forms\Components\Select::make('vaccine_id')
                        ->label('Vakcina')
                        ->relationship('vaccine', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Forms\Components\Select::make('batch_id')
                        ->label('Batch')
                        ->relationship('batch', 'batch_number')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->batch_number} (istek: {$record->expiry_date?->format('d.m.Y')})"),
                    Forms\Components\Select::make('administered_by')
                        ->label('Primijenio/la')
                        ->relationship('administrator', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName())
                        ->required(),
                    Forms\Components\DateTimePicker::make('administered_at')
                        ->label('Vrijeme primjene')
                        ->required()
                        ->default(now()),
                ])->columns(2),

            Forms\Components\Section::make('Detalji primjene')
                ->schema([
                    Forms\Components\Select::make('route')
                        ->options([
                            'SC' => 'SC (subkutano)',
                            'IM' => 'IM (intramuskularno)',
                            'IN' => 'IN (intranasalno)',
                            'ORAL' => 'ORAL (oralno)',
                        ])
                        ->required(),
                    Forms\Components\TextInput::make('site')
                        ->label('Mjesto injekcije')
                        ->placeholder('npr. levo rame, desno rame...'),
                    Forms\Components\TextInput::make('dose_given')
                        ->label('Primijenjena doza')
                        ->numeric()
                        ->step(0.001),
                    Forms\Components\TextInput::make('dose_unit')
                        ->label('Jedinica')
                        ->placeholder('ml, mg...'),
                    Forms\Components\Toggle::make('is_booster')
                        ->label('Ponovni doza (booster)')
                        ->default(false),
                ])->columns(3),

            Forms\Components\Section::make('Certifikat i sljedeća vakcinacija')
                ->schema([
                    Forms\Components\TextInput::make('certificate_number')
                        ->label('Broj certifikata')
                        ->placeholder('Generira se automatski'),
                    Forms\Components\DatePicker::make('next_due_at')
                        ->label('Sljedeća vakcinacija')
                        ->placeholder('Izračunava se automatski'),
                    Forms\Components\KeyValue::make('certificate_data')
                        ->label('Podaci certifikata')
                        ->keyLabel('Polje')
                        ->valueLabel('Vrijednost'),
                    Forms\Components\TextInput::make('certificate_qr_hash')
                        ->label('QR hash')
                        ->placeholder('Generira se automatski'),
                ])->columns(2),

            Forms\Components\Section::make('Napomene')
                ->schema([
                    Forms\Components\Textarea::make('adverse_reaction')
                        ->label('Nepočeljna reakcija')
                        ->rows(3),
                    Forms\Components\Textarea::make('notes')
                        ->label('Napomene')
                        ->rows(3),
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
                Tables\Columns\TextColumn::make('animal.owner.full_name')
                    ->label('Vlasnik')
                    ->getStateUsing(fn (Vaccination $record) => $record->animal?->owner?->getFullName() ?? '—')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('vaccine.name')
                    ->label('Vakcina')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('batch.batch_number')
                    ->label('Batch')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\BadgeColumn::make('route')
                    ->colors([
                        'primary' => 'SC',
                        'info' => 'IM',
                        'success' => 'IN',
                        'warning' => 'ORAL',
                    ]),
                Tables\Columns\TextColumn::make('administered_at')
                    ->label('Primijenjeno')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('next_due_at')
                    ->label('Sljedeća')
                    ->date()
                    ->sortable()
                    ->color(fn (Vaccination $record) => $record->isDue() ? 'danger' : ($record->getDaysUntilDue() !== null && $record->getDaysUntilDue() <= 7 ? 'warning' : 'success')),
                Tables\Columns\IconColumn::make('is_booster')
                    ->label('Booster')
                    ->boolean(),
                Tables\Columns\TextColumn::make('certificate_number')
                    ->label('Certifikat')
                    ->searchable()
                    ->placeholder('—'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('vaccine_id')
                    ->relationship('vaccine', 'name'),
                Tables\Filters\TernaryFilter::make('is_booster')
                    ->label('Booster'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('generate_certificate')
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
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('administered_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVaccinations::route('/'),
            'create' => Pages\CreateVaccination::route('/create'),
            'view' => Pages\ViewVaccination::route('/{record}'),
            'edit' => Pages\EditVaccination::route('/{record}/edit'),
        ];
    }
}
