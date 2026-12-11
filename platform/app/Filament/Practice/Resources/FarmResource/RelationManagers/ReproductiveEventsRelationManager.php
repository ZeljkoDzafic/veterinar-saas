<?php

namespace App\Filament\Practice\Resources\FarmResource\RelationManagers;

use App\Models\ReproductiveEvent;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ReproductiveEventsRelationManager extends RelationManager
{
    protected static string $relationship = 'reproductiveEvents';

    protected static ?string $recordTitleAttribute = 'event_type';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('owner_portal.filament.reproduction');
    }

    public function form(Form $form): Form
    {
        $t = fn (string $k) => __('owner_portal.filament.'.$k);

        return $form->schema([
            Forms\Components\Select::make('herd_animal_id')->label($t('ear_tag'))
                ->options(fn () => $this->getOwnerRecord()->herdAnimals()->pluck('ear_tag', 'id'))->searchable()->required(),
            Forms\Components\Select::make('event_type')->label($t('event_type'))
                ->options(collect(ReproductiveEvent::TYPES)->mapWithKeys(fn ($k) => [$k => $t('repro_'.$k)])->all())->required(),
            Forms\Components\DatePicker::make('event_date')->label($t('event_date'))->default(now())->required(),
            Forms\Components\DatePicker::make('expected_calving_date')->label($t('expected_calving'))->helperText($t('expected_calving_help')),
            Forms\Components\TextInput::make('sire_info')->label($t('sire'))->maxLength(255),
            Forms\Components\TextInput::make('outcome')->label($t('outcome'))->maxLength(255),
            Forms\Components\Textarea::make('notes')->label($t('notes'))->columnSpanFull(),
            Forms\Components\Toggle::make('owner_visible')->label($t('owner_visible'))->default(true),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        $t = fn (string $k) => __('owner_portal.filament.'.$k);

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('event_date')->label($t('event_date'))->date('d.m.Y')->sortable(),
                Tables\Columns\TextColumn::make('herdAnimal.ear_tag')->label($t('ear_tag')),
                Tables\Columns\TextColumn::make('event_type')->label($t('event_type'))->badge()
                    ->formatStateUsing(fn (string $state) => $t('repro_'.$state)),
                Tables\Columns\TextColumn::make('expected_calving_date')->label($t('expected_calving'))->date('d.m.Y'),
            ])
            ->defaultSort('event_date', 'desc')
            ->headerActions([
                Tables\Actions\CreateAction::make()->mutateFormDataUsing(fn (array $data) => $data + ['recorded_by' => auth()->id()]),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }
}
