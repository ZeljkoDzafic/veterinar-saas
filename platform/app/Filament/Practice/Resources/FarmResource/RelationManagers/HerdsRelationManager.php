<?php

namespace App\Filament\Practice\Resources\FarmResource\RelationManagers;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class HerdsRelationManager extends RelationManager
{
    protected static string $relationship = 'herds';

    protected static ?string $title = 'Stada';

    protected static ?string $recordTitleAttribute = 'name';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Naziv stada')
                ->required()
                ->maxLength(255),
            Select::make('species_id')
                ->label('Vrsta')
                ->relationship('species', 'code')
                ->searchable()
                ->preload()
                ->required(),
            TextInput::make('head_count')
                ->label('Broj grla')
                ->numeric()
                ->default(0)
                ->minValue(0),
            Toggle::make('is_active')
                ->label('Aktivno stado')
                ->default(true),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Naziv')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('species.code')
                    ->label('Vrsta'),
                TextColumn::make('head_count')
                    ->label('Broj grla')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktivno')
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
