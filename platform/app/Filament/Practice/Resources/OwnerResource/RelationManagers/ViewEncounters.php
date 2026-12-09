<?php

namespace App\Filament\Practice\Resources\OwnerResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ViewEncounters extends RelationManager
{
    protected static string $relationship = 'encounters';

    protected static ?string $title = 'Pregledi';

    protected static ?string $icon = 'heroicon-o-stethoscope';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('animal_id')
                ->label('Životinja')
                ->relationship('animal', 'name')
                ->searchable()
                ->preload()
                ->required(),
            Forms\Components\Select::make('type')
                ->options([
                    'consultation' => 'Konsultacija',
                    'vaccination' => 'Vakcinacija',
                    'surgery' => 'Kirurgija',
                    'emergency' => 'Hitni slučaj',
                    'hospitalization' => 'Hospitalizacija',
                    'recheck' => 'Kontrola',
                    'telemedicine' => 'Telemedicina',
                    'euthanasia' => 'Eutanazija',
                ])
                ->required(),
            Forms\Components\DateTimePicker::make('started_at')
                ->label('Početo'),
            Forms\Components\Select::make('status')
                ->options([
                    'planned' => 'Planirano',
                    'in_progress' => 'U toku',
                    'completed' => 'Završeno',
                    'cancelled' => 'Otkazano',
                ])
                ->default('planned'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\TextColumn::make('animal.name')
                    ->label('Životinja')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('type')
                    ->label('Tip')
                    ->colors([
                        'primary' => 'consultation',
                        'success' => 'vaccination',
                        'danger' => 'surgery',
                        'warning' => 'emergency',
                        'info' => 'hospitalization',
                        'gray' => 'recheck',
                        'purple' => 'telemedicine',
                        'secondary' => 'euthanasia',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'consultation' => 'Konsultacija',
                        'vaccination' => 'Vakcinacija',
                        'surgery' => 'Kirurgija',
                        'emergency' => 'Hitni',
                        'hospitalization' => 'Hospitalizacija',
                        'recheck' => 'Kontrola',
                        'telemedicine' => 'Telemed.',
                        'euthanasia' => 'Eutanazija',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('started_at')
                    ->label('Početo')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('practitioner.getFullName')
                    ->label('Veterinar')
                    ->placeholder('—'),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'gray' => 'planned',
                        'primary' => 'in_progress',
                        'success' => 'completed',
                        'danger' => 'cancelled',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'planned' => 'Planirano',
                        'in_progress' => 'U toku',
                        'completed' => 'Završeno',
                        'cancelled' => 'Otkazano',
                        default => $state,
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'consultation' => 'Konsultacija',
                        'vaccination' => 'Vakcinacija',
                        'surgery' => 'Kirurgija',
                        'emergency' => 'Hitni',
                        'hospitalization' => 'Hospitalizacija',
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'planned' => 'Planirano',
                        'in_progress' => 'U toku',
                        'completed' => 'Završeno',
                        'cancelled' => 'Otkazano',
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
            ])
            ->defaultSort('started_at', 'desc');
    }
}
