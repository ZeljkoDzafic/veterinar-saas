<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\DocumentResource\Pages;
use App\Filament\Support\TranslatedResource;
use App\Models\Document;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class DocumentResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Document::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Dokumenti i komunikacija';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Osnovne informacije')
                ->schema([
                    Forms\Components\Select::make('type')
                        ->options([
                            'invoice' => 'Račun',
                            'certificate' => 'Certifikat',
                            'report' => 'Izvještaj',
                            'consent_form' => 'Obrazac pristanka',
                            'lab_result' => 'Lab. nalaz',
                            'prescription' => 'Recept',
                            'image' => 'Slika',
                            'other' => 'Ostalo',
                        ])
                        ->required(),
                    Forms\Components\Select::make('owner_id')
                        ->label('Vlasnik')
                        ->relationship('owner', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName()),
                    Forms\Components\Select::make('animal_id')
                        ->label('Životinja')
                        ->relationship('animal', 'name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->name} ({$record->owner?->getFullName()})"),
                    Forms\Components\Select::make('encounter_id')
                        ->label('Pregled')
                        ->relationship('encounter', 'id')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->animal?->name} - {$record->type} - {$record->started_at?->format('d.m.Y')}"),
                    Forms\Components\Select::make('visibility')
                        ->options([
                            'private' => 'Privatno',
                            'owner' => 'Vlasniku',
                            'organization' => 'Organizaciji',
                            'public' => 'Javno',
                        ])
                        ->default('private'),
                ])->columns(2),

            Forms\Components\Section::make('Datoteka')
                ->schema([
                    Forms\Components\FileUpload::make('storage_path')
                        ->label('Datoteka')
                        ->disk('documents')
                        ->directory('documents')
                        ->acceptedFileTypes(['application/pdf', 'image/*', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])
                        ->maxSize(10240)
                        ->required()
                        ->columnSpanFull()
                        ->getUploadedFileNameForStorageUsing(
                            fn (object $file): string => (string) \Str::uuid().'.'.$file->getClientOriginalExtension()
                        )
                        ->afterStateHydrated(function (Forms\Set $set, $state) {
                            if ($state) {
                                $path = \Storage::disk('documents')->path($state);
                                if (file_exists($path)) {
                                    $set('file_size', filesize($path));
                                    $set('checksum', hash_file('sha256', $path));
                                }
                            }
                        }),
                ])->columns(1),

            Forms\Components\Section::make('Metapodaci')
                ->schema([
                    Forms\Components\TextInput::make('filename')
                        ->label('Naziv datoteke')
                        ->disabled(),
                    Forms\Components\TextInput::make('original_filename')
                        ->label('Originalni naziv')
                        ->disabled(),
                    Forms\Components\TextInput::make('mime_type')
                        ->label('MIME tip')
                        ->disabled(),
                    Forms\Components\TextInput::make('file_size')
                        ->label('Veličina (bytes)')
                        ->numeric()
                        ->disabled(),
                    Forms\Components\TextInput::make('checksum')
                        ->label('SHA-256 checksum')
                        ->disabled()
                        ->columnSpanFull(),
                    Forms\Components\KeyValue::make('metadata')
                        ->label('Dodatni metapodaci')
                        ->keyLabel('Ključ')
                        ->valueLabel('Vrijednost'),
                ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('type')
                    ->label('Tip')
                    ->badge()
                    ->colors([
                        'primary' => 'invoice',
                        'success' => 'certificate',
                        'info' => 'report',
                        'warning' => 'consent_form',
                        'gray' => 'lab_result',
                        'purple' => 'prescription',
                        'pink' => 'image',
                        'secondary' => 'other',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'invoice' => 'Račun',
                        'certificate' => 'Certifikat',
                        'report' => 'Izvještaj',
                        'consent_form' => 'Pristanak',
                        'lab_result' => 'Lab. nalaz',
                        'prescription' => 'Recept',
                        'image' => 'Slika',
                        'other' => 'Ostalo',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('original_filename')
                    ->label('Datoteka')
                    ->searchable()
                    ->limit(40)
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('animal.name')
                    ->label('Životinja')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('owner.full_name')
                    ->label('Vlasnik')
                    ->getStateUsing(fn (Document $record) => $record->owner?->getFullName() ?? '—')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\BadgeColumn::make('visibility')
                    ->colors([
                        'danger' => 'private',
                        'success' => 'owner',
                        'primary' => 'organization',
                        'gray' => 'public',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'private' => 'Privatno',
                        'owner' => 'Vlasnik',
                        'organization' => 'Organizacija',
                        'public' => 'Javno',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('file_size')
                    ->label('Veličina')
                    ->getStateUsing(fn (Document $record) => \Number::format($record->file_size / 1024, 1).' KB')
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'warning' => 'uploading',
                        'info' => 'processing',
                        'success' => 'ready',
                        'danger' => 'failed',
                        'gray' => 'archived',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'uploading' => 'Upload',
                        'processing' => 'Obrada',
                        'ready' => 'Spremno',
                        'failed' => 'Greška',
                        'archived' => 'Arhivirano',
                        default => $state,
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'invoice' => 'Račun',
                        'certificate' => 'Certifikat',
                        'report' => 'Izvještaj',
                        'consent_form' => 'Prstanak',
                        'lab_result' => 'Lab. nalaz',
                        'prescription' => 'Recept',
                        'image' => 'Slika',
                        'other' => 'Ostalo',
                    ]),
                Tables\Filters\SelectFilter::make('visibility')
                    ->options([
                        'private' => 'Privatno',
                        'owner' => 'Vlasnik',
                        'organization' => 'Organizacija',
                        'public' => 'Javno',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('download')
                    ->label('Preuzmi')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('primary')
                    ->url(fn (Document $record) => $record->getUrl(), shouldOpenInNewTab: true),
                Tables\Actions\Action::make('share')
                    ->label('Dijeli')
                    ->icon('heroicon-o-share')
                    ->color('success')
                    ->form([
                        Forms\Components\TextInput::make('expires_in_minutes')
                            ->label('Ističe za (minute)')
                            ->numeric()
                            ->default(60)
                            ->required(),
                        Forms\Components\Textarea::make('allowed_emails')
                            ->label('Dozvoljeni emailovi (po jedan po retku)')
                            ->rows(3),
                    ])
                    ->action(function (Document $record, array $data) {
                        $share = $record->createShare(
                            $data['expires_in_minutes'],
                            array_filter(array_map('trim', explode("\n", $data['allowed_emails'] ?? '')))
                        );
                        Notification::make()
                            ->title('Link za dijeljenje generiran')
                            ->body($share->getSignedUrl())
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDocuments::route('/'),
            'create' => Pages\CreateDocument::route('/create'),
            'view' => Pages\ViewDocument::route('/{record}'),
            'edit' => Pages\EditDocument::route('/{record}/edit'),
        ];
    }
}
