<?php

namespace App\Filament\Practice\Resources\OwnerResource\RelationManagers;

use App\Models\Animal;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ViewAnimals extends RelationManager
{
    protected static string $relationship = 'animals';

    protected static ?string $title = 'Životinje';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-identification';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->required(),
            Select::make('species_id')
                ->label('Vrsta')
                ->relationship('species', 'code')
                ->searchable()
                ->preload()
                ->required(),
            Select::make('breed_id')
                ->label('Pasmena')
                ->relationship('breed', 'code')
                ->searchable()
                ->preload(),
            Select::make('sex')
                ->options([
                    'male' => 'Mušjak',
                    'female' => 'Ženka',
                    'neutered_male' => 'Kastriran mušjak',
                    'spayed_female' => 'Sterilizirana ženka',
                    'unknown' => 'Nepoznato',
                ])
                ->required(),
            DatePicker::make('date_of_birth')
                ->label('Datum rođenja'),
            TextInput::make('microchip')
                ->label('Mikročip')
                ->maxLength(50),
            TextInput::make('passport_number')
                ->label('Broj pasoša'),
            Select::make('status')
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
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('species.code')
                    ->label('Vrsta')
                    ->badge()
                    ->color('info'),
                TextColumn::make('breed.code')
                    ->label('Pasmina')
                    ->toggleable(),
                TextColumn::make('sex')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'male' => 'primary',
                        'female' => 'danger',
                        'neutered_male' => 'info',
                        'spayed_female' => 'success',
                        'unknown' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'male' => 'M',
                        'female' => 'Ž',
                        'neutered_male' => 'M (kastr.)',
                        'spayed_female' => 'Ž (ster.)',
                        'unknown' => '?',
                        default => $state,
                    }),
                TextColumn::make('age')
                    ->label('Starost')
                    ->getStateUsing(fn (Animal $record) => $record->getAge() ?? '—'),
                TextColumn::make('microchip')
                    ->label('Mikročip')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'gray',
                        'deceased' => 'danger',
                        'transferred' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Aktivna',
                        'inactive' => 'Neaktivna',
                        'deceased' => 'Umrla',
                        'transferred' => 'Prenesena',
                        default => $state,
                    }),
            ])
            ->filters([
                SelectFilter::make('species_id')
                    ->relationship('species', 'code'),
                SelectFilter::make('status')
                    ->options([
                        'active' => 'Aktivna',
                        'inactive' => 'Neaktivna',
                        'deceased' => 'Umrla',
                        'transferred' => 'Prenesena',
                    ]),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }
}
