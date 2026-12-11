<?php

namespace App\Filament\Practice\Resources\AnimalResource\RelationManagers;

use App\Domain\Clinical\AnimalChartService;
use App\Models\AnimalAllergy;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ViewAllergies extends RelationManager
{
    protected static string $relationship = 'allergies';

    protected static ?string $title = 'Alergije';

    protected static ?string $icon = 'heroicon-o-exclamation-triangle';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('allergen')->label('Alergen')->required()->maxLength(150),
            Forms\Components\TextInput::make('reaction')->label('Reakcija')->maxLength(255),
            Forms\Components\Select::make('severity')->label('Težina')->options([
                'mild' => 'Blaga', 'moderate' => 'Umjerena', 'severe' => 'Teška',
            ])->default('moderate')->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('allergen')
            ->columns([
                Tables\Columns\TextColumn::make('allergen')->label('Alergen'),
                Tables\Columns\TextColumn::make('reaction')->label('Reakcija')->placeholder('—'),
                Tables\Columns\BadgeColumn::make('severity')->label('Težina')
                    ->colors(['gray' => 'mild', 'warning' => 'moderate', 'danger' => 'severe'])
                    ->formatStateUsing(fn (string $state): string => ['mild' => 'Blaga', 'moderate' => 'Umjerena', 'severe' => 'Teška'][$state] ?? $state),
                Tables\Columns\TextColumn::make('resolved_at')->label('Riješeno')->date()->placeholder('Aktivna'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->using(fn (array $data, $livewire) => app(AnimalChartService::class)->addAllergy(
                    $livewire->getOwnerRecord(), $data['allergen'], $data['reaction'] ?? null, $data['severity'], auth()->id(),
                )),
            ])
            ->actions([
                Tables\Actions\Action::make('resolve')->label('Označi riješenom')->icon('heroicon-o-check')
                    ->visible(fn (AnimalAllergy $record): bool => $record->resolved_at === null)
                    ->action(fn (AnimalAllergy $record) => app(AnimalChartService::class)->resolveAllergy($record)),
            ]);
    }
}
