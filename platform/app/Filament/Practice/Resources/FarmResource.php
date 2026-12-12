<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\FarmResource\Pages;
use App\Filament\Practice\Resources\FarmResource\RelationManagers\HealthEventsRelationManager;
use App\Filament\Practice\Resources\FarmResource\RelationManagers\HerdAnimalsRelationManager;
use App\Filament\Practice\Resources\FarmResource\RelationManagers\HerdsRelationManager;
use App\Filament\Practice\Resources\FarmResource\RelationManagers\ReproductiveEventsRelationManager;
use App\Filament\Support\TranslatedResource;
use App\Models\Farm;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class FarmResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Farm::class;

    protected static ?string $navigationIcon = 'heroicon-o-home-modern';

    protected static ?string $navigationGroup = 'Gazdinstva';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'gazdinstvo';

    protected static ?string $pluralModelLabel = 'gazdinstva';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Osnovne informacije')
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->label('Naziv gazdinstva')
                        ->required()
                        ->maxLength(255),
                    Forms\Components\Select::make('owner_id')
                        ->label('Vlasnik')
                        ->relationship('owner', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName()),
                    Forms\Components\TextInput::make('address')
                        ->label('Adresa'),
                    Forms\Components\TextInput::make('city')
                        ->label('Grad')
                        ->maxLength(255),
                    Forms\Components\Toggle::make('is_active')
                        ->label('Aktivno gazdinstvo')
                        ->default(true),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Naziv')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('owner.first_name')
                    ->label('Vlasnik')
                    ->searchable(),
                Tables\Columns\TextColumn::make('city')
                    ->label('Grad')
                    ->searchable(),
                Tables\Columns\TextColumn::make('herds_count')
                    ->label('Stada')
                    ->counts('herds'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktivno')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Samo aktivna'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
    }

    public static function getRelations(): array
    {
        return [
            HerdsRelationManager::class,
            HerdAnimalsRelationManager::class,
            HealthEventsRelationManager::class,
            ReproductiveEventsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFarms::route('/'),
            'create' => Pages\CreateFarm::route('/create'),
            'view' => Pages\ViewFarm::route('/{record}'),
            'edit' => Pages\EditFarm::route('/{record}/edit'),
        ];
    }
}
