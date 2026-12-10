<?php

namespace App\Filament\Practice\Resources\OwnerResource\RelationManagers;

use App\Models\Animal;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ViewAnimals extends RelationManager
{
    protected static string $relationship = 'animals';

    protected static ?string $title = 'Životinje';

    protected static ?string $icon = 'heroicon-o-identification';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->required(),
            Forms\Components\Select::make('species_id')
                ->label('Vrsta')
                ->relationship('species', 'code')
                ->searchable()
                ->preload()
                ->required(),
            Forms\Components\Select::make('breed_id')
                ->label('Pasmena')
                ->relationship('breed', 'code')
                ->searchable()
                ->preload(),
            Forms\Components\Select::make('sex')
                ->options([
                    'male' => 'Mušjak',
                    'female' => 'Ženka',
                    'neutered_male' => 'Kastriran mušjak',
                    'spayed_female' => 'Sterilizirana ženka',
                    'unknown' => 'Nepoznato',
                ])
                ->required(),
            Forms\Components\DatePicker::make('date_of_birth')
                ->label('Datum rođenja'),
            Forms\Components\TextInput::make('microchip')
                ->label('Mikročip')
                ->maxLength(50),
            Forms\Components\TextInput::make('passport_number')
                ->label('Broj pasoša'),
            Forms\Components\Select::make('status')
                ->options([
                    'active' => 'Aktivna',
                    'inactive' => 'Neaktivna',
                    'deceased' => 'Umrla',
                    'transferred' => 'Prenesena',
                ])
                ->default('active'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('species.code')
                    ->label('Vrsta')
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('breed.code')
                    ->label('Pasmina')
                    ->toggleable(),
                Tables\Columns\BadgeColumn::make('sex')
                    ->colors([
                        'primary' => 'male',
                        'danger' => 'female',
                        'info' => 'neutered_male',
                        'success' => 'spayed_female',
                        'gray' => 'unknown',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'male' => 'M',
                        'female' => 'Ž',
                        'neutered_male' => 'M (kastr.)',
                        'spayed_female' => 'Ž (ster.)',
                        'unknown' => '?',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('age')
                    ->label('Starost')
                    ->getStateUsing(fn (Animal $record) => $record->getAge() ?? '—'),
                Tables\Columns\TextColumn::make('microchip')
                    ->label('Mikročip')
                    ->searchable()
                    ->placeholder('—'),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'success' => 'active',
                        'gray' => 'inactive',
                        'danger' => 'deceased',
                        'warning' => 'transferred',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Aktivna',
                        'inactive' => 'Neaktivna',
                        'deceased' => 'Umrla',
                        'transferred' => 'Prenesena',
                        default => $state,
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('species_id')
                    ->relationship('species', 'code'),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Aktivna',
                        'inactive' => 'Neaktivna',
                        'deceased' => 'Umrla',
                        'transferred' => 'Prenesena',
                    ]),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }
}
