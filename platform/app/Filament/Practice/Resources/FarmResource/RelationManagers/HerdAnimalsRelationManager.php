<?php

namespace App\Filament\Practice\Resources\FarmResource\RelationManagers;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class HerdAnimalsRelationManager extends RelationManager
{
    protected static string $relationship = 'herdAnimals';

    protected static ?string $recordTitleAttribute = 'ear_tag';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('owner_portal.filament.herd_animals');
    }

    public function form(Schema $schema): Schema
    {
        $t = fn (string $k) => __('owner_portal.filament.'.$k);

        return $schema->components([
            TextInput::make('ear_tag')->label($t('ear_tag'))->required()->maxLength(64),
            TextInput::make('secondary_id')->label($t('secondary_id'))->maxLength(64),
            Select::make('species_id')->label($t('species'))->relationship('species', 'code')->searchable()->preload()->required(),
            Select::make('farm_herd_id')->label($t('herd'))
                ->options(fn () => $this->getOwnerRecord()->herds()->pluck('name', 'id')),
            Select::make('sex')->label($t('sex'))->options([
                'male' => $t('sex_male'), 'female' => $t('sex_female'), 'unknown' => $t('sex_unknown'),
            ])->default('unknown')->required(),
            DatePicker::make('birth_date')->label($t('birth_date')),
            TextInput::make('location')->label($t('location'))->maxLength(255),
            Select::make('status')->label($t('status'))->options([
                'active' => $t('animal_active'), 'sold' => $t('animal_sold'), 'deceased' => $t('animal_deceased'),
            ])->default('active')->required(),
            Textarea::make('notes')->label($t('notes'))->columnSpanFull(),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        $t = fn (string $k) => __('owner_portal.filament.'.$k);

        return $table
            ->columns([
                TextColumn::make('ear_tag')->label($t('ear_tag'))->searchable()->sortable(),
                TextColumn::make('species.code')->label($t('species')),
                TextColumn::make('herd.name')->label($t('herd')),
                TextColumn::make('location')->label($t('location')),
                TextColumn::make('status')->label($t('status'))->badge(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
