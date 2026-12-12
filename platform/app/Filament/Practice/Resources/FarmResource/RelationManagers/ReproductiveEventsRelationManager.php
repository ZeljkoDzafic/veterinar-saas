<?php

namespace App\Filament\Practice\Resources\FarmResource\RelationManagers;

use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use App\Models\ReproductiveEvent;
use Filament\Forms;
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

    public function form(Schema $schema): Schema
    {
        $t = fn (string $k) => __('owner_portal.filament.'.$k);

        return $schema->components([
            Select::make('herd_animal_id')->label($t('ear_tag'))
                ->options(fn () => $this->getOwnerRecord()->herdAnimals()->pluck('ear_tag', 'id'))->searchable()->required(),
            Select::make('event_type')->label($t('event_type'))
                ->options(collect(ReproductiveEvent::TYPES)->mapWithKeys(fn ($k) => [$k => $t('repro_'.$k)])->all())->required(),
            DatePicker::make('event_date')->label($t('event_date'))->default(now())->required(),
            DatePicker::make('expected_calving_date')->label($t('expected_calving'))->helperText($t('expected_calving_help')),
            TextInput::make('sire_info')->label($t('sire'))->maxLength(255),
            TextInput::make('outcome')->label($t('outcome'))->maxLength(255),
            Textarea::make('notes')->label($t('notes'))->columnSpanFull(),
            Toggle::make('owner_visible')->label($t('owner_visible'))->default(true),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        $t = fn (string $k) => __('owner_portal.filament.'.$k);

        return $table
            ->columns([
                TextColumn::make('event_date')->label($t('event_date'))->date('d.m.Y')->sortable(),
                TextColumn::make('herdAnimal.ear_tag')->label($t('ear_tag')),
                TextColumn::make('event_type')->label($t('event_type'))->badge()
                    ->formatStateUsing(fn (string $state) => $t('repro_'.$state)),
                TextColumn::make('expected_calving_date')->label($t('expected_calving'))->date('d.m.Y'),
            ])
            ->defaultSort('event_date', 'desc')
            ->headerActions([
                CreateAction::make()->mutateDataUsing(fn (array $data) => $data + ['recorded_by' => auth()->id()]),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
