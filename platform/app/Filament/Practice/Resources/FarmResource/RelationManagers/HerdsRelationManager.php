<?php

namespace App\Filament\Practice\Resources\FarmResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class HerdsRelationManager extends RelationManager
{
    protected static string $relationship = 'herds';

    protected static ?string $title = 'Stada';

    protected static ?string $recordTitleAttribute = 'name';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('Naziv stada')
                ->required()
                ->maxLength(255),
            Forms\Components\Select::make('species_id')
                ->label('Vrsta')
                ->relationship('species', 'code')
                ->searchable()
                ->preload()
                ->required(),
            Forms\Components\TextInput::make('head_count')
                ->label('Broj grla')
                ->numeric()
                ->default(0)
                ->minValue(0),
            Forms\Components\Toggle::make('is_active')
                ->label('Aktivno stado')
                ->default(true),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Naziv')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('species.code')
                    ->label('Vrsta'),
                Tables\Columns\TextColumn::make('head_count')
                    ->label('Broj grla')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktivno')
                    ->boolean(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}
