<?php

namespace App\Filament\Practice\Resources\AnimalResource\RelationManagers;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\CreateAction;
use App\Domain\Clinical\AnimalChartService;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ViewWeights extends RelationManager
{
    protected static string $relationship = 'weights';

    protected static ?string $title = 'Težina';

    protected static string | \BackedEnum | null $icon = 'heroicon-o-scale';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('weight_kg')->label('Težina (kg)')->numeric()->minValue(0.01)->maxValue(9999)->required(),
            DatePicker::make('measured_at')->label('Datum mjerenja')->default(now())->maxDate(now())->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('weight_kg')
            ->columns([
                TextColumn::make('measured_at')->label('Datum')->date()->sortable(),
                TextColumn::make('weight_kg')->label('Težina (kg)'),
            ])
            ->headerActions([
                // Goes through the service so the animal row keeps the latest weight.
                CreateAction::make()->using(fn (array $data, $livewire) => app(AnimalChartService::class)->recordWeight(
                    $livewire->getOwnerRecord(), (float) $data['weight_kg'], Carbon::parse($data['measured_at']), auth()->id(),
                )),
            ])
            ->defaultSort('measured_at', 'desc');
    }
}
