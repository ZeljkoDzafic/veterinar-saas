<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\LabSampleResource\Pages;
use App\Filament\Support\TranslatedResource;
use App\Models\LabSample;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/** Uzorci i nalazi: unosi i uredjuje veterinar; vlasnik vidi tek kad se uzorak oslobodi (released_to_owner). */
class LabSampleResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = LabSample::class;

    protected static ?string $navigationIcon = 'heroicon-o-beaker';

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

    public static function form(Form $form): Form
    {
        $t = fn (string $k) => __('owner_portal.filament.'.$k);

        return $form->schema([
            Forms\Components\Section::make($t('sample'))->schema([
                Forms\Components\Select::make('owner_id')->label($t('owner'))->relationship('owner', 'first_name')
                    ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName())->searchable()->preload()->required(),
                Forms\Components\TextInput::make('sample_code')->label($t('sample_code'))->required()->maxLength(64),
                Forms\Components\TextInput::make('sample_type')->label($t('sample_type'))->required()->maxLength(64),
                Forms\Components\DateTimePicker::make('collected_at')->label($t('collected_at'))->default(now())->required(),
                Forms\Components\TextInput::make('collected_by_name')->label($t('collected_by'))->default(fn () => auth()->user()?->getFullName())->maxLength(255),
                Forms\Components\TagsInput::make('tests_requested')->label($t('tests_requested')),
                Forms\Components\Select::make('animal_id')->label($t('subject_pet'))->relationship('animal', 'name')->searchable()->preload(),
                Forms\Components\Select::make('farm_id')->label($t('subject_farm'))->relationship('farm', 'name')->searchable()->preload(),
                Forms\Components\Select::make('herd_animal_id')->label($t('subject_herd_animal'))->relationship('herdAnimal', 'ear_tag')->searchable()->preload(),
            ])->columns(2),
            Forms\Components\Section::make($t('lab'))->schema([
                Forms\Components\Select::make('status')->label($t('status'))->options(static::statusOptions())->default('received')->required(),
                Forms\Components\TextInput::make('external_lab_name')->label($t('external_lab'))->maxLength(255),
                Forms\Components\DateTimePicker::make('sent_to_lab_at')->label($t('sent_to_lab_at')),
                Forms\Components\DateTimePicker::make('reported_at')->label($t('reported_at')),
                Forms\Components\Repeater::make('results')->label($t('results'))->schema([
                    Forms\Components\TextInput::make('name')->label($t('result_name'))->required(),
                    Forms\Components\TextInput::make('value')->label($t('result_value'))->required(),
                    Forms\Components\TextInput::make('unit')->label($t('result_unit')),
                    Forms\Components\TextInput::make('ref_low')->label($t('ref_low')),
                    Forms\Components\TextInput::make('ref_high')->label($t('ref_high')),
                    Forms\Components\Select::make('flag')->label($t('flag'))->options(['N' => 'N', 'H' => 'H', 'L' => 'L', 'HH' => 'HH', 'LL' => 'LL', 'A' => 'A', 'P' => 'P']),
                ])->columns(6)->columnSpanFull()->defaultItems(0),
                Forms\Components\Select::make('result_document_id')->label($t('pdf'))
                    ->relationship('document', 'original_filename', fn ($query) => $query->where('type', 'lab_result'))->searchable()->preload(),
                Forms\Components\Textarea::make('veterinarian_note')->label($t('vet_note'))->columnSpanFull(),
                Forms\Components\Toggle::make('released_to_owner')->label($t('released'))->helperText($t('released_help')),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $k) => __('owner_portal.filament.'.$k);

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sample_code')->label($t('sample_code'))->searchable()->sortable(),
                Tables\Columns\TextColumn::make('owner.first_name')->label($t('owner')),
                Tables\Columns\TextColumn::make('sample_type')->label($t('sample_type')),
                Tables\Columns\TextColumn::make('collected_at')->label($t('collected_at'))->dateTime('d.m.Y H:i')->sortable(),
                Tables\Columns\TextColumn::make('status')->label($t('status'))->badge()->formatStateUsing(fn (string $state) => $t('status_'.$state)),
                Tables\Columns\IconColumn::make('released_to_owner')->label($t('released'))->boolean(),
            ])
            ->filters([Tables\Filters\SelectFilter::make('status')->label($t('status'))->options(static::statusOptions())])
            ->actions([Tables\Actions\EditAction::make()])
            ->defaultSort('collected_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLabSamples::route('/'),
            'create' => Pages\CreateLabSample::route('/create'),
            'edit' => Pages\EditLabSample::route('/{record}/edit'),
        ];
    }
}
