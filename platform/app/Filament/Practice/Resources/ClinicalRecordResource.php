<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\ClinicalRecordResource\Pages;
use App\Filament\Practice\Support\AiNoteDraftSection;
use App\Filament\Support\TranslatedResource;
use App\Models\ClinicalRecord;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ClinicalRecordResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = ClinicalRecord::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Klinika';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Osnovne informacije')
                ->schema([
                    Forms\Components\Select::make('encounter_id')
                        ->label('Pregled')
                        ->relationship('encounter', 'id')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->animal?->name} - {$record->type} - {$record->started_at?->format('d.m.Y H:i')}")
                        ->required(),
                    Forms\Components\Select::make('animal_id')
                        ->label('Životinja')
                        ->relationship('animal', 'name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->name} ({$record->owner?->getFullName()})")
                        ->required(),
                    Forms\Components\Select::make('record_type')
                        ->label('Tip zapisa')
                        ->options([
                            'soap' => 'SOAP',
                            'anesthesia' => 'Anestezija',
                            'surgery' => 'Kirurgija',
                            'hospitalization' => 'Hospitalizacija',
                            'discharge' => 'Otpustni list',
                            'referral' => 'Uputnica',
                            'certificate' => 'Potvrda/Uvjerenje',
                            'prescription' => 'Recept',
                        ])
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn (Forms\Set $set) => $set('structured_data', [])),
                    Forms\Components\Select::make('status')
                        ->options([
                            'draft' => 'Nacrt',
                            'signed' => 'Potpisan',
                            'corrected' => 'Ispravljen',
                            'entered_in_error' => 'Unesen u pogrešku',
                        ])
                        ->default('draft'),
                    Forms\Components\Select::make('author_id')
                        ->label('Autor')
                        ->relationship('author', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName())
                        ->required()
                        ->default(auth()->id()),
                ])->columns(2),

            AiNoteDraftSection::make(),

            Forms\Components\Section::make('SOAP sadržaj')
                ->schema([
                    Forms\Components\Textarea::make('subjective')
                        ->label('Subjektivno (S)')
                        ->rows(4)
                        ->placeholder('Anamneza, simptomi, žalbe vlasnika...')
                        ->visible(fn (Forms\Get $get) => $get('record_type') === 'soap'),
                    Forms\Components\Textarea::make('objective')
                        ->label('Objektivno (O)')
                        ->rows(4)
                        ->placeholder('Klinički pregled, vitalni znaci, nalazi...')
                        ->visible(fn (Forms\Get $get) => $get('record_type') === 'soap'),
                    Forms\Components\Textarea::make('assessment')
                        ->label('Procjena (A)')
                        ->rows(3)
                        ->placeholder('Dijagnoza, diferencijalna dijagnoza...')
                        ->visible(fn (Forms\Get $get) => $get('record_type') === 'soap'),
                    Forms\Components\Textarea::make('plan')
                        ->label('Plan (P)')
                        ->rows(4)
                        ->placeholder('Liječenje, preporuke, kontrole...')
                        ->visible(fn (Forms\Get $get) => $get('record_type') === 'soap'),
                ])->columns(1)
                ->visible(fn (Forms\Get $get) => $get('record_type') === 'soap'),

            Forms\Components\Section::make('Struktirani podaci (za anesteziju/kirurgiju/hospitalizaciju)')
                ->schema([
                    Forms\Components\KeyValue::make('structured_data')
                        ->label('Struktirani podaci')
                        ->keyLabel('Polje')
                        ->valueLabel('Vrijednost')
                        ->visible(fn (Forms\Get $get) => in_array($get('record_type'), ['anesthesia', 'surgery', 'hospitalization', 'discharge'])),
                ])->columns(1)
                ->visible(fn (Forms\Get $get) => in_array($get('record_type'), ['anesthesia', 'surgery', 'hospitalization', 'discharge'])),

            Forms\Components\Section::make('Prilozi i verzioniranje')
                ->schema([
                    Forms\Components\FileUpload::make('attachments')
                        ->label('Prilozi')
                        ->multiple()
                        ->directory('clinical-records/attachments')
                        ->acceptedFileTypes(['application/pdf', 'image/*']),
                    Forms\Components\TextInput::make('version')
                        ->label('Verzija')
                        ->numeric()
                        ->default(1)
                        ->disabled(),
                    Forms\Components\Select::make('previous_version_id')
                        ->label('Prethodna verzija')
                        ->relationship('previousVersion', 'id')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "Verzija {$record->version} - {$record->created_at->format('d.m.Y H:i')}")
                        ->visible(fn (Forms\Get $get) => $get('record_type') === 'corrected'),
                    Forms\Components\Textarea::make('correction_reason')
                        ->label('Razlog ispravke')
                        ->rows(2)
                        ->visible(fn (Forms\Get $get) => $get('record_type') === 'corrected'),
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
                Tables\Columns\TextColumn::make('encounter.type')
                    ->label('Tip pregleda')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'consultation' => 'primary',
                        'vaccination' => 'success',
                        'surgery' => 'danger',
                        'emergency' => 'warning',
                        'hospitalization' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'consultation' => 'Konsultacija',
                        'vaccination' => 'Vakcinacija',
                        'surgery' => 'Kirurgija',
                        'emergency' => 'Hitni',
                        'hospitalization' => 'Hospitalizacija',
                        default => $state,
                    }),
                Tables\Columns\BadgeColumn::make('record_type')
                    ->label('Tip zapisa')
                    ->colors([
                        'primary' => 'soap',
                        'warning' => 'anesthesia',
                        'danger' => 'surgery',
                        'info' => 'hospitalization',
                        'success' => 'discharge',
                        'gray' => 'referral',
                        'purple' => 'certificate',
                        'pink' => 'prescription',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'soap' => 'SOAP',
                        'anesthesia' => 'Anestezija',
                        'surgery' => 'Kirurgija',
                        'hospitalization' => 'Hospitalizacija',
                        'discharge' => 'Otpustni list',
                        'referral' => 'Uputnica',
                        'certificate' => 'Potvrda',
                        'prescription' => 'Recept',
                        default => $state,
                    }),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'gray' => 'draft',
                        'success' => 'signed',
                        'warning' => 'corrected',
                        'danger' => 'entered_in_error',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'draft' => 'Nacrt',
                        'signed' => 'Potpisan',
                        'corrected' => 'Ispravljen',
                        'entered_in_error' => 'Greška',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('author')
                    ->label('Autor')
                    ->getStateUsing(fn (ClinicalRecord $record) => $record->author?->getFullName() ?? '—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('signed_at')
                    ->label('Potpisano')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('version')
                    ->label('Verzija')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Kreirano')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('record_type')
                    ->options([
                        'soap' => 'SOAP',
                        'anesthesia' => 'Anestezija',
                        'surgery' => 'Kirurgija',
                        'hospitalization' => 'Hospitalizacija',
                        'discharge' => 'Otpustni list',
                        'referral' => 'Uputnica',
                        'certificate' => 'Potvrda',
                        'prescription' => 'Recept',
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => 'Nacrt',
                        'signed' => 'Potpisan',
                        'corrected' => 'Ispravljen',
                        'entered_in_error' => 'Greška',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()
                    ->visible(fn (ClinicalRecord $record) => $record->status === 'draft'),
                Tables\Actions\Action::make('sign')
                    ->label('Potpiši')
                    ->icon('heroicon-o-pencil')
                    ->color('success')
                    ->visible(fn (ClinicalRecord $record) => $record->status === 'draft' && $record->author_id === auth()->id())
                    ->requiresConfirmation()
                    ->action(fn (ClinicalRecord $record) => $record->sign(auth()->user())),
                Tables\Actions\Action::make('correct')
                    ->label('Ispravi')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->visible(fn (ClinicalRecord $record) => $record->status === 'signed' && $record->author_id === auth()->id())
                    ->form([
                        Forms\Components\Textarea::make('correction_reason')
                            ->label('Razlog ispravke')
                            ->required()
                            ->rows(3),
                        Forms\Components\Textarea::make('subjective')
                            ->label('Subjektivno (S)'),
                        Forms\Components\Textarea::make('objective')
                            ->label('Objektivno (O)'),
                        Forms\Components\Textarea::make('assessment')
                            ->label('Procjena (A)'),
                        Forms\Components\Textarea::make('plan')
                            ->label('Plan (P)'),
                    ])
                    ->action(fn (ClinicalRecord $record, array $data) => $record->correct($data, $data['correction_reason'], auth()->user())),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn (ClinicalRecord $record) => $record->status === 'draft'),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListClinicalRecords::route('/'),
            'create' => Pages\CreateClinicalRecord::route('/create'),
            'view' => Pages\ViewClinicalRecord::route('/{record}'),
            'edit' => Pages\EditClinicalRecord::route('/{record}/edit'),
        ];
    }
}
