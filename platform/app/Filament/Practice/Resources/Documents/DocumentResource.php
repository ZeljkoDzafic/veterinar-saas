<?php

namespace App\Filament\Practice\Resources\Documents;

use App\Filament\Practice\Resources\Documents\Pages\CreateDocument;
use App\Filament\Practice\Resources\Documents\Pages\EditDocument;
use App\Filament\Practice\Resources\Documents\Pages\ListDocuments;
use App\Filament\Practice\Resources\Documents\Pages\ViewDocument;
use App\Filament\Support\TranslatedResource;
use App\Models\Document;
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
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Number;
use Storage;
use Str;

class DocumentResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Document::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|\UnitEnum|null $navigationGroup = 'Dokumenti i komunikacija';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Osnovne informacije')
                ->schema([
                    Select::make('type')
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
                    Select::make('owner_id')
                        ->label('Vlasnik')
                        ->relationship('owner', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName()),
                    Select::make('animal_id')
                        ->label('Životinja')
                        ->relationship('animal', 'name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->name} ({$record->owner?->getFullName()})"),
                    Select::make('encounter_id')
                        ->label('Pregled')
                        ->relationship('encounter', 'id')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->animal?->name} - {$record->type} - {$record->started_at?->format('d.m.Y')}"),
                    Select::make('visibility')
                        ->options([
                            'private' => 'Privatno',
                            'owner' => 'Vlasniku',
                            'organization' => 'Organizaciji',
                            'public' => 'Javno',
                        ])
                        ->default('private'),
                ])->columns(2),

            Section::make('Datoteka')
                ->schema([
                    FileUpload::make('storage_path')
                        ->label('Datoteka')
                        ->disk('documents')
                        ->directory('documents')
                        ->acceptedFileTypes(['application/pdf', 'image/*', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])
                        ->maxSize(10240)
                        ->required()
                        ->columnSpanFull()
                        ->getUploadedFileNameForStorageUsing(
                            fn (object $file): string => (string) Str::uuid().'.'.$file->getClientOriginalExtension()
                        )
                        ->afterStateHydrated(function (Set $set, $state) {
                            if ($state) {
                                $path = Storage::disk('documents')->path($state);
                                if (file_exists($path)) {
                                    $set('file_size', filesize($path));
                                    $set('checksum', hash_file('sha256', $path));
                                }
                            }
                        }),
                ])->columns(1),

            Section::make('Metapodaci')
                ->schema([
                    TextInput::make('filename')
                        ->label('Naziv datoteke')
                        ->disabled(),
                    TextInput::make('original_filename')
                        ->label('Originalni naziv')
                        ->disabled(),
                    TextInput::make('mime_type')
                        ->label('MIME tip')
                        ->disabled(),
                    TextInput::make('file_size')
                        ->label('Veličina (bytes)')
                        ->numeric()
                        ->disabled(),
                    TextInput::make('checksum')
                        ->label('SHA-256 checksum')
                        ->disabled()
                        ->columnSpanFull(),
                    KeyValue::make('metadata')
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
                TextColumn::make('type')
                    ->label('Tip')
                    ->badge()
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'invoice' => 'primary',
                        'certificate' => 'success',
                        'report' => 'info',
                        'consent_form' => 'warning',
                        'lab_result' => 'gray',
                        'prescription' => 'purple',
                        'image' => 'pink',
                        'other' => 'gray',
                        default => 'gray',
                    })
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
                TextColumn::make('original_filename')
                    ->label('Datoteka')
                    ->searchable()
                    ->limit(40)
                    ->weight('medium'),
                TextColumn::make('animal.name')
                    ->label('Životinja')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('owner.full_name')
                    ->label('Vlasnik')
                    ->getStateUsing(fn (Document $record) => $record->owner?->getFullName() ?? '—')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('visibility')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'private' => 'danger',
                        'owner' => 'success',
                        'organization' => 'primary',
                        'public' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'private' => 'Privatno',
                        'owner' => 'Vlasnik',
                        'organization' => 'Organizacija',
                        'public' => 'Javno',
                        default => $state,
                    }),
                TextColumn::make('file_size')
                    ->label('Veličina')
                    ->getStateUsing(fn (Document $record) => Number::format($record->file_size / 1024, 1).' KB')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'uploading' => 'warning',
                        'processing' => 'info',
                        'ready' => 'success',
                        'failed' => 'danger',
                        'archived' => 'gray',
                        default => 'gray',
                    })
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
                SelectFilter::make('type')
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
                SelectFilter::make('visibility')
                    ->options([
                        'private' => 'Privatno',
                        'owner' => 'Vlasnik',
                        'organization' => 'Organizacija',
                        'public' => 'Javno',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('download')
                    ->label('Preuzmi')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('primary')
                    ->url(fn (Document $record) => $record->getUrl(), shouldOpenInNewTab: true),
                Action::make('share')
                    ->label('Dijeli')
                    ->icon('heroicon-o-share')
                    ->color('success')
                    ->schema([
                        TextInput::make('expires_in_minutes')
                            ->label('Ističe za (minute)')
                            ->numeric()
                            ->default(60)
                            ->required(),
                        Textarea::make('allowed_emails')
                            ->label('Dozvoljeni emailovi (po jedan po retku)')
                            ->rows(3),
                    ])
                    ->action(function (Document $record, array $data) {
                        $share = $record->createShare(
                            $data['expires_in_minutes'],
                            array_filter(array_map('trim', explode("\n", $data['allowed_emails'] ?? '')), static fn (mixed $v): bool => (bool) $v)
                        );
                        Notification::make()
                            ->title('Link za dijeljenje generiran')
                            ->body($share->getSignedUrl())
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDocuments::route('/'),
            'create' => CreateDocument::route('/create'),
            'view' => ViewDocument::route('/{record}'),
            'edit' => EditDocument::route('/{record}/edit'),
        ];
    }
}
