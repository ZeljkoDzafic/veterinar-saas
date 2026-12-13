<?php

namespace App\Filament\Practice\Resources\AnimalResource\RelationManagers;

use App\Domain\Documents\AnimalAttachmentService;
use App\Models\Animal;
use App\Models\Document;
use App\Support\Audit\AuditLogger;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/** Prilozi uz životinju: pregled i dodavanje (PDF, JPEG, PNG), preuzimanje uz audit. Briše se samo kroz retenciju. */
class ViewAttachments extends RelationManager
{
    protected static string $relationship = 'documents';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-paper-clip';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('attachments.title');
    }

    /** Adding an attachment is not editing the chart: allowed on the view page too (relation managers there are read-only by default). */
    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')->label(__('attachments.type'))->options(collect(AnimalAttachmentService::TYPES)->mapWithKeys(fn (string $t) => [$t => __('attachments.types.'.$t)])->all())->default('report')->required()->native(false),
            Select::make('visibility')->label(__('attachments.visibility'))->options(collect(AnimalAttachmentService::VISIBILITIES)->mapWithKeys(fn (string $v) => [$v => __('attachments.visibilities.'.$v)])->all())->default('private')->required()->native(false)
                ->helperText(__('attachments.visibility_help')),
            FileUpload::make('file')->label(__('attachments.file'))->storeFiles(false)->required()
                ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])->maxSize((int) (AnimalAttachmentService::MAX_BYTES / 1024))
                ->helperText(__('attachments.file_help')),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('original_filename')
            ->columns([
                TextColumn::make('type')->label(__('attachments.type'))->badge()->formatStateUsing(fn (string $state) => trans()->has('attachments.types.'.$state) ? __('attachments.types.'.$state) : $state),
                TextColumn::make('original_filename')->label(__('attachments.file'))->limit(40),
                TextColumn::make('file_size')->label(__('attachments.size'))->formatStateUsing(fn ($state) => number_format(((int) $state) / 1024, 1, ',', '.').' KB'),
                TextColumn::make('visibility')->label(__('attachments.visibility'))->badge()->formatStateUsing(fn (string $state) => trans()->has('attachments.visibilities.'.$state) ? __('attachments.visibilities.'.$state) : $state),
                TextColumn::make('uploader.first_name')->label(__('attachments.by'))->formatStateUsing(fn ($state, Document $r) => (string) ($r->uploader?->getFullName() ?? '-')),
                TextColumn::make('created_at')->label(__('attachments.added'))->dateTime('d.m.Y. H:i')->sortable(),
            ])
            ->headerActions([
                CreateAction::make()->label(__('attachments.add'))->modalHeading(__('attachments.add'))
                    ->using(function (array $data, $livewire) {
                        $animal = $livewire->getOwnerRecord();
                        $file = $data['file'] ?? null;
                        if (! $animal instanceof Animal || ! ($file instanceof TemporaryUploadedFile || $file instanceof UploadedFile)) {
                            throw new InvalidArgumentException('empty');
                        }
                        try {
                            return app(AnimalAttachmentService::class)->attach($animal, $file, (string) $data['type'], (string) $data['visibility'], auth()->id());
                        } catch (InvalidArgumentException $e) {
                            Notification::make()->danger()->title(__('attachments.errors.'.$e->getMessage()))->send();
                            $livewire->halt();

                            throw $e;
                        }
                    }),
            ])
            ->recordActions([
                Action::make('download')->label(__('attachments.download'))->icon('heroicon-o-arrow-down-tray')
                    ->action(function (Document $record) {
                        $disk = Storage::disk($record->storage_disk);
                        abort_unless($disk->exists($record->storage_path), 404);
                        app(AuditLogger::class)->record('document.downloaded_by_staff', $record, ['animal_id' => $record->animal_id]);

                        return $disk->download($record->storage_path, $record->original_filename, ['X-Content-Type-Options' => 'nosniff']);
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
