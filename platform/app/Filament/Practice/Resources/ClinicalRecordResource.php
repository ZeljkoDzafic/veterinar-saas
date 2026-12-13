<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\ClinicalRecordResource\Pages\CreateClinicalRecord;
use App\Filament\Practice\Resources\ClinicalRecordResource\Pages\EditClinicalRecord;
use App\Filament\Practice\Resources\ClinicalRecordResource\Pages\ListClinicalRecords;
use App\Filament\Practice\Resources\ClinicalRecordResource\Pages\ViewClinicalRecord;
use App\Filament\Practice\Support\AiNoteDraftSection;
use App\Filament\Support\TranslatedResource;
use App\Models\ClinicalRecord;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ClinicalRecordResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = ClinicalRecord::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|\UnitEnum|null $navigationGroup = 'Klinika';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Osnovne informacije')
                ->schema([
                    Select::make('encounter_id')
                        ->label('Pregled')
                        ->relationship('encounter', 'id')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->animal?->name} - {$record->type} - {$record->started_at?->format('d.m.Y H:i')}")
                        ->required(),
                    Select::make('animal_id')
                        ->label('Životinja')
                        ->relationship('animal', 'name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->name} ({$record->owner?->getFullName()})")
                        ->required(),
                    Select::make('record_type')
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
                        ->afterStateUpdated(fn (Set $set) => $set('structured_data', [])),
                    Select::make('status')
                        ->options([
                            'draft' => 'Nacrt',
                            'signed' => 'Potpisan',
                            'corrected' => 'Ispravljen',
                            'entered_in_error' => 'Unesen u pogrešku',
                        ])
                        ->default('draft'),
                    Select::make('author_id')
                        ->label('Autor')
                        ->relationship('author', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName())
                        ->required()
                        ->default(auth()->id()),
                ])->columns(2),

            AiNoteDraftSection::make(),

            Section::make('SOAP sadržaj')
                ->schema([
                    Textarea::make('subjective')
                        ->label('Subjektivno (S)')
                        ->rows(4)
                        ->placeholder('Anamneza, simptomi, žalbe vlasnika...')
                        ->visible(fn (Get $get) => $get('record_type') === 'soap'),
                    Textarea::make('objective')
                        ->label('Objektivno (O)')
                        ->rows(4)
                        ->placeholder('Klinički pregled, vitalni znaci, nalazi...')
                        ->visible(fn (Get $get) => $get('record_type') === 'soap'),
                    Textarea::make('assessment')
                        ->label('Procjena (A)')
                        ->rows(3)
                        ->placeholder('Dijagnoza, diferencijalna dijagnoza...')
                        ->visible(fn (Get $get) => $get('record_type') === 'soap'),
                    Textarea::make('plan')
                        ->label('Plan (P)')
                        ->rows(4)
                        ->placeholder('Liječenje, preporuke, kontrole...')
                        ->visible(fn (Get $get) => $get('record_type') === 'soap'),
                ])->columns(1)
                ->visible(fn (Get $get) => $get('record_type') === 'soap'),

            Section::make('Struktirani podaci (za anesteziju/kirurgiju/hospitalizaciju)')
                ->schema([
                    KeyValue::make('structured_data')
                        ->label('Struktirani podaci')
                        ->keyLabel('Polje')
                        ->valueLabel('Vrijednost')
                        ->visible(fn (Get $get) => in_array($get('record_type'), ['anesthesia', 'surgery', 'hospitalization', 'discharge'])),
                ])->columns(1)
                ->visible(fn (Get $get) => in_array($get('record_type'), ['anesthesia', 'surgery', 'hospitalization', 'discharge'])),

            Section::make('Prilozi i verzioniranje')
                ->schema([
                    FileUpload::make('attachments')
                        ->label('Prilozi')
                        ->multiple()
                        ->directory('clinical-records/attachments')
                        ->acceptedFileTypes(['application/pdf', 'image/*']),
                    TextInput::make('version')
                        ->label('Verzija')
                        ->numeric()
                        ->default(1)
                        ->disabled(),
                    Select::make('previous_version_id')
                        ->label('Prethodna verzija')
                        ->relationship('previousVersion', 'id')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "Verzija {$record->version} - {$record->created_at->format('d.m.Y H:i')}")
                        ->visible(fn (Get $get) => $get('record_type') === 'corrected'),
                    Textarea::make('correction_reason')
                        ->label('Razlog ispravke')
                        ->rows(2)
                        ->visible(fn (Get $get) => $get('record_type') === 'corrected'),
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
                TextColumn::make('encounter.type')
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
                TextColumn::make('record_type')
                    ->label('Tip zapisa')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'soap' => 'primary',
                        'anesthesia' => 'warning',
                        'surgery' => 'danger',
                        'hospitalization' => 'info',
                        'discharge' => 'success',
                        'referral' => 'gray',
                        'certificate' => 'purple',
                        'prescription' => 'pink',
                        default => 'gray',
                    })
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
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'draft' => 'gray',
                        'signed' => 'success',
                        'corrected' => 'warning',
                        'entered_in_error' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'draft' => 'Nacrt',
                        'signed' => 'Potpisan',
                        'corrected' => 'Ispravljen',
                        'entered_in_error' => 'Greška',
                        default => $state,
                    }),
                TextColumn::make('author')
                    ->label('Autor')
                    ->getStateUsing(fn (ClinicalRecord $record) => $record->author?->getFullName() ?? '—')
                    ->toggleable(),
                TextColumn::make('signed_at')
                    ->label('Potpisano')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('version')
                    ->label('Verzija')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Kreirano')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('record_type')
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
                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Nacrt',
                        'signed' => 'Potpisan',
                        'corrected' => 'Ispravljen',
                        'entered_in_error' => 'Greška',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (ClinicalRecord $record) => $record->status === 'draft'),
                Action::make('sign')
                    ->label('Potpiši')
                    ->icon('heroicon-o-pencil')
                    ->color('success')
                    ->visible(fn (ClinicalRecord $record) => $record->status === 'draft' && $record->author_id === auth()->id())
                    ->requiresConfirmation()
                    ->action(fn (ClinicalRecord $record) => $record->sign(auth()->user())),
                Action::make('correct')
                    ->label('Ispravi')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->visible(fn (ClinicalRecord $record) => $record->status === 'signed' && $record->author_id === auth()->id())
                    ->schema([
                        Textarea::make('correction_reason')
                            ->label('Razlog ispravke')
                            ->required()
                            ->rows(3),
                        Textarea::make('subjective')
                            ->label('Subjektivno (S)'),
                        Textarea::make('objective')
                            ->label('Objektivno (O)'),
                        Textarea::make('assessment')
                            ->label('Procjena (A)'),
                        Textarea::make('plan')
                            ->label('Plan (P)'),
                    ])
                    ->action(fn (ClinicalRecord $record, array $data) => $record->correct($data, $data['correction_reason'], auth()->user())),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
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
            'index' => ListClinicalRecords::route('/'),
            'create' => CreateClinicalRecord::route('/create'),
            'view' => ViewClinicalRecord::route('/{record}'),
            'edit' => EditClinicalRecord::route('/{record}/edit'),
        ];
    }
}
