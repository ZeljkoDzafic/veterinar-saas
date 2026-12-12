<?php

namespace App\Filament\Practice\Resources\OwnerResource\RelationManagers;

use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DateTimePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ViewEncounters extends RelationManager
{
    protected static string $relationship = 'encounters';

    protected static ?string $title = 'Pregledi';

    protected static string | \BackedEnum | null $icon = 'heroicon-o-heart';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('animal_id')
                ->label('Životinja')
                ->relationship('animal', 'name')
                ->searchable()
                ->preload()
                ->required(),
            Select::make('type')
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
            DateTimePicker::make('started_at')
                ->label('Početo'),
            Select::make('status')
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
                TextColumn::make('animal.name')
                    ->label('Životinja')
                    ->searchable()
                    ->sortable(),
                BadgeColumn::make('type')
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
                TextColumn::make('started_at')
                    ->label('Početo')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('practitioner.getFullName')
                    ->label('Veterinar')
                    ->placeholder('—'),
                BadgeColumn::make('status')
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
                SelectFilter::make('type')
                    ->options([
                        'consultation' => 'Konsultacija',
                        'vaccination' => 'Vakcinacija',
                        'surgery' => 'Kirurgija',
                        'emergency' => 'Hitni',
                        'hospitalization' => 'Hospitalizacija',
                    ]),
                SelectFilter::make('status')
                    ->options([
                        'planned' => 'Planirano',
                        'in_progress' => 'U toku',
                        'completed' => 'Završeno',
                        'cancelled' => 'Otkazano',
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
            ])
            ->defaultSort('started_at', 'desc');
    }
}
