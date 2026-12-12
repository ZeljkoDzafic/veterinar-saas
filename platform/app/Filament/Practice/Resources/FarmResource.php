<?php

namespace App\Filament\Practice\Resources;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Filament\Practice\Resources\FarmResource\Pages\ListFarms;
use App\Filament\Practice\Resources\FarmResource\Pages\CreateFarm;
use App\Filament\Practice\Resources\FarmResource\Pages\ViewFarm;
use App\Filament\Practice\Resources\FarmResource\Pages\EditFarm;
use App\Filament\Practice\Resources\FarmResource\Pages;
use App\Filament\Practice\Resources\FarmResource\RelationManagers\HealthEventsRelationManager;
use App\Filament\Practice\Resources\FarmResource\RelationManagers\HerdAnimalsRelationManager;
use App\Filament\Practice\Resources\FarmResource\RelationManagers\HerdsRelationManager;
use App\Filament\Practice\Resources\FarmResource\RelationManagers\ReproductiveEventsRelationManager;
use App\Filament\Support\TranslatedResource;
use App\Models\Farm;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class FarmResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Farm::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-home-modern';

    protected static string | \UnitEnum | null $navigationGroup = 'Gazdinstva';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'gazdinstvo';

    protected static ?string $pluralModelLabel = 'gazdinstva';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Osnovne informacije')
                ->schema([
                    TextInput::make('name')
                        ->label('Naziv gazdinstva')
                        ->required()
                        ->maxLength(255),
                    Select::make('owner_id')
                        ->label('Vlasnik')
                        ->relationship('owner', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName()),
                    TextInput::make('address')
                        ->label('Adresa'),
                    TextInput::make('city')
                        ->label('Grad')
                        ->maxLength(255),
                    Toggle::make('is_active')
                        ->label('Aktivno gazdinstvo')
                        ->default(true),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Naziv')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('owner.first_name')
                    ->label('Vlasnik')
                    ->searchable(),
                TextColumn::make('city')
                    ->label('Grad')
                    ->searchable(),
                TextColumn::make('herds_count')
                    ->label('Stada')
                    ->counts('herds'),
                IconColumn::make('is_active')
                    ->label('Aktivno')
                    ->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Samo aktivna'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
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
            'index' => ListFarms::route('/'),
            'create' => CreateFarm::route('/create'),
            'view' => ViewFarm::route('/{record}'),
            'edit' => EditFarm::route('/{record}/edit'),
        ];
    }
}
