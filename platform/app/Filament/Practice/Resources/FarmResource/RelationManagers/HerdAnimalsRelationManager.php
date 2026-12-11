<?php

namespace App\Filament\Practice\Resources\FarmResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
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

    public function form(Form $form): Form
    {
        $t = fn (string $k) => __('owner_portal.filament.'.$k);

        return $form->schema([
            Forms\Components\TextInput::make('ear_tag')->label($t('ear_tag'))->required()->maxLength(64),
            Forms\Components\TextInput::make('secondary_id')->label($t('secondary_id'))->maxLength(64),
            Forms\Components\Select::make('species_id')->label($t('species'))->relationship('species', 'code')->searchable()->preload()->required(),
            Forms\Components\Select::make('farm_herd_id')->label($t('herd'))
                ->options(fn () => $this->getOwnerRecord()->herds()->pluck('name', 'id')),
            Forms\Components\Select::make('sex')->label($t('sex'))->options([
                'male' => $t('sex_male'), 'female' => $t('sex_female'), 'unknown' => $t('sex_unknown'),
            ])->default('unknown')->required(),
            Forms\Components\DatePicker::make('birth_date')->label($t('birth_date')),
            Forms\Components\TextInput::make('location')->label($t('location'))->maxLength(255),
            Forms\Components\Select::make('status')->label($t('status'))->options([
                'active' => $t('animal_active'), 'sold' => $t('animal_sold'), 'deceased' => $t('animal_deceased'),
            ])->default('active')->required(),
            Forms\Components\Textarea::make('notes')->label($t('notes'))->columnSpanFull(),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        $t = fn (string $k) => __('owner_portal.filament.'.$k);

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('ear_tag')->label($t('ear_tag'))->searchable()->sortable(),
                Tables\Columns\TextColumn::make('species.code')->label($t('species')),
                Tables\Columns\TextColumn::make('herd.name')->label($t('herd')),
                Tables\Columns\TextColumn::make('location')->label($t('location')),
                Tables\Columns\TextColumn::make('status')->label($t('status'))->badge(),
            ])
            ->headerActions([Tables\Actions\CreateAction::make()])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }
}
