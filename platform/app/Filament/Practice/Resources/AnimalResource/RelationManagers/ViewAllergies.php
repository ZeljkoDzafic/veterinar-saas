<?php

namespace App\Filament\Practice\Resources\AnimalResource\RelationManagers;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Actions\CreateAction;
use Filament\Actions\Action;
use App\Domain\Clinical\AnimalChartService;
use App\Models\AnimalAllergy;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ViewAllergies extends RelationManager
{
    protected static string $relationship = 'allergies';

    protected static ?string $title = 'Alergije';

    protected static string | \BackedEnum | null $icon = 'heroicon-o-exclamation-triangle';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('allergen')->label('Alergen')->required()->maxLength(150),
            TextInput::make('reaction')->label('Reakcija')->maxLength(255),
            Select::make('severity')->label('Težina')->options([
                'mild' => 'Blaga', 'moderate' => 'Umjerena', 'severe' => 'Teška',
            ])->default('moderate')->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('allergen')
            ->columns([
                TextColumn::make('allergen')->label('Alergen'),
                TextColumn::make('reaction')->label('Reakcija')->placeholder('—'),
                BadgeColumn::make('severity')->label('Težina')
                    ->colors(['gray' => 'mild', 'warning' => 'moderate', 'danger' => 'severe'])
                    ->formatStateUsing(fn (string $state): string => ['mild' => 'Blaga', 'moderate' => 'Umjerena', 'severe' => 'Teška'][$state] ?? $state),
                TextColumn::make('resolved_at')->label('Riješeno')->date()->placeholder('Aktivna'),
            ])
            ->headerActions([
                CreateAction::make()->using(fn (array $data, $livewire) => app(AnimalChartService::class)->addAllergy(
                    $livewire->getOwnerRecord(), $data['allergen'], $data['reaction'] ?? null, $data['severity'], auth()->id(),
                )),
            ])
            ->recordActions([
                Action::make('resolve')->label('Označi riješenom')->icon('heroicon-o-check')
                    ->visible(fn (AnimalAllergy $record): bool => $record->resolved_at === null)
                    ->action(fn (AnimalAllergy $record) => app(AnimalChartService::class)->resolveAllergy($record)),
            ]);
    }
}
