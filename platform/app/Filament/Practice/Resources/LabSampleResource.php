<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\LabSampleResource\Pages\CreateLabSample;
use App\Filament\Practice\Resources\LabSampleResource\Pages\EditLabSample;
use App\Filament\Practice\Resources\LabSampleResource\Pages\ListLabSamples;
use App\Filament\Support\TranslatedResource;
use App\Models\LabSample;
use App\Domain\Documents\AnimalAttachmentService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Uzorci i nalazi: unosi i uredjuje veterinar; vlasnik vidi tek kad se uzorak oslobodi (released_to_owner). */
class LabSampleResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = LabSample::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-beaker';

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): ?string
    {
        return __('owner_portal.filament.lab_group');
    }

    public static function getModelLabel(): string
    {
        return __('owner_portal.filament.sample');
    }

    public static function getPluralModelLabel(): string
    {
        return __('owner_portal.filament.samples');
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        return collect(LabSample::STATUSES)->mapWithKeys(fn ($s) => [$s => __('owner_portal.filament.status_'.$s)])->all();
    }

    /** OP-11: upload the PDF report straight from the sample (content-checked, private until the sample is released). */
    public static function attachPdfAction(): Action
    {
        return Action::make('attachPdf')
            ->label(__('owner_portal.filament.attach_pdf'))->icon('heroicon-o-document-arrow-up')
            ->schema([
                FileUpload::make('file')->label(__('owner_portal.filament.pdf'))->storeFiles(false)->required()
                    ->acceptedFileTypes(['application/pdf'])->maxSize((int) (AnimalAttachmentService::MAX_BYTES / 1024))
                    ->helperText(__('owner_portal.filament.attach_pdf_help')),
            ])
            ->action(function (LabSample $record, array $data): void {
                $file = $data['file'] ?? null;
                try {
                    if (! ($file instanceof TemporaryUploadedFile || $file instanceof UploadedFile)) {
                        throw new InvalidArgumentException('empty');
                    }
                    app(AnimalAttachmentService::class)->attachLabResult($record, $file, auth()->id());
                    Notification::make()->success()->title(__('owner_portal.filament.attach_pdf_done'))->send();
                } catch (InvalidArgumentException $e) {
                    Notification::make()->danger()->title(__('attachments.errors.'.$e->getMessage()))->send();
                }
            });
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $k) => __('owner_portal.filament.'.$k);

        return $schema->components([
            Section::make($t('sample'))->schema([
                Select::make('owner_id')->label($t('owner'))->relationship('owner', 'first_name')
                    ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName())->searchable()->preload()->required(),
                TextInput::make('sample_code')->label($t('sample_code'))->required()->maxLength(64),
                TextInput::make('sample_type')->label($t('sample_type'))->required()->maxLength(64),
                DateTimePicker::make('collected_at')->label($t('collected_at'))->default(now())->required(),
                TextInput::make('collected_by_name')->label($t('collected_by'))->default(fn () => auth()->user()?->getFullName())->maxLength(255),
                TagsInput::make('tests_requested')->label($t('tests_requested')),
                Select::make('animal_id')->label($t('subject_pet'))->relationship('animal', 'name')->searchable()->preload(),
                Select::make('farm_id')->label($t('subject_farm'))->relationship('farm', 'name')->searchable()->preload(),
                Select::make('herd_animal_id')->label($t('subject_herd_animal'))->relationship('herdAnimal', 'ear_tag')->searchable()->preload(),
            ])->columns(2),
            Section::make($t('lab'))->schema([
                Select::make('status')->label($t('status'))->options(static::statusOptions())->default('received')->required(),
                TextInput::make('external_lab_name')->label($t('external_lab'))->maxLength(255),
                DateTimePicker::make('sent_to_lab_at')->label($t('sent_to_lab_at')),
                DateTimePicker::make('reported_at')->label($t('reported_at')),
                Repeater::make('results')->label($t('results'))->schema([
                    TextInput::make('name')->label($t('result_name'))->required(),
                    TextInput::make('value')->label($t('result_value'))->required(),
                    TextInput::make('unit')->label($t('result_unit')),
                    TextInput::make('ref_low')->label($t('ref_low')),
                    TextInput::make('ref_high')->label($t('ref_high')),
                    Select::make('flag')->label($t('flag'))->options(['N' => 'N', 'H' => 'H', 'L' => 'L', 'HH' => 'HH', 'LL' => 'LL', 'A' => 'A', 'P' => 'P']),
                ])->columns(6)->columnSpanFull()->defaultItems(0),
                Select::make('result_document_id')->label($t('pdf'))
                    ->relationship('document', 'original_filename', fn ($query) => $query->where('type', 'lab_result'))->searchable()->preload(),
                Textarea::make('veterinarian_note')->label($t('vet_note'))->columnSpanFull(),
                Toggle::make('released_to_owner')->label($t('released'))->helperText($t('released_help')),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $k) => __('owner_portal.filament.'.$k);

        return $table
            ->columns([
                TextColumn::make('sample_code')->label($t('sample_code'))->searchable()->sortable(),
                TextColumn::make('owner.first_name')->label($t('owner')),
                TextColumn::make('sample_type')->label($t('sample_type')),
                TextColumn::make('collected_at')->label($t('collected_at'))->dateTime('d.m.Y H:i')->sortable(),
                TextColumn::make('status')->label($t('status'))->badge()->formatStateUsing(fn (string $state) => $t('status_'.$state)),
                IconColumn::make('released_to_owner')->label($t('released'))->boolean(),
            ])
            ->filters([SelectFilter::make('status')->label($t('status'))->options(static::statusOptions())])
            ->recordActions([EditAction::make(), static::attachPdfAction()])
            ->defaultSort('collected_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLabSamples::route('/'),
            'create' => CreateLabSample::route('/create'),
            'edit' => EditLabSample::route('/{record}/edit'),
        ];
    }
}
