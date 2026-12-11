<?php

namespace App\Filament\Practice\Resources\AnimalResource\RelationManagers;

use App\Domain\Clinical\AnimalChartService;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ViewWeights extends RelationManager
{
    protected static string $relationship = 'weights';

    protected static ?string $title = 'Težina';

    protected static ?string $icon = 'heroicon-o-scale';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('weight_kg')->label('Težina (kg)')->numeric()->minValue(0.01)->maxValue(9999)->required(),
            Forms\Components\DatePicker::make('measured_at')->label('Datum mjerenja')->default(now())->maxDate(now())->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('weight_kg')
            ->columns([
                Tables\Columns\TextColumn::make('measured_at')->label('Datum')->date()->sortable(),
                Tables\Columns\TextColumn::make('weight_kg')->label('Težina (kg)'),
            ])
            ->headerActions([
                // Goes through the service so the animal row keeps the latest weight.
                Tables\Actions\CreateAction::make()->using(fn (array $data, $livewire) => app(AnimalChartService::class)->recordWeight(
                    $livewire->getOwnerRecord(), (float) $data['weight_kg'], Carbon::parse($data['measured_at']), auth()->id(),
                )),
            ])
            ->defaultSort('measured_at', 'desc');
    }
}
