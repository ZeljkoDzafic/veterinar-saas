<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\RoomResource\Pages;
use App\Filament\Support\TranslatedResource;
use App\Models\Room;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class RoomResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Room::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'Resursi i dostupnost';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Osnovne informacije')
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->label('Naziv')
                        ->required(),
                    Forms\Components\Select::make('type')
                        ->options([
                            'exam' => 'Pregledna',
                            'surgery' => 'Operacijska sala',
                            'hospitalization' => 'Hospitalizacija',
                            'imaging' => 'Slikanje',
                            'lab' => 'Laboratorij',
                            'treatment' => 'Liječenje',
                            'isolation' => 'Izolaacija',
                            'recovery' => 'Oporavak',
                            'dental' => 'Stomatologija',
                            'ultrasound' => 'Ultrazvuk',
                            'endoscopy' => 'Endoskopija',
                        ])
                        ->required(),
                    Forms\Components\TextInput::make('capacity')
                        ->label('Kapacitet')
                        ->numeric()
                        ->default(1),
                    Forms\Components\KeyValue::make('equipment')
                        ->label('Oprema')
                        ->keyLabel('Oprema')
                        ->valueLabel('Količina/Detalji'),
                ])->columns(2),

            Forms\Components\Section::make('Postavke')
                ->schema([
                    Forms\Components\Toggle::make('is_active')
                        ->label('Aktivna')
                        ->default(true),
                    Forms\Components\Toggle::make('requires_sterilization')
                        ->label('Zahtijeva sterilizaciju')
                        ->default(false),
                    Forms\Components\TextInput::make('sterilization_duration_minutes')
                        ->label('Trajanje sterilizacije (min)')
                        ->numeric()
                        ->default(30),
                    Forms\Components\KeyValue::make('settings')
                        ->label('Dodatne postavke')
                        ->keyLabel('Ključ')
                        ->valueLabel('Vrijednost'),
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
                Tables\Columns\BadgeColumn::make('type')
                    ->label('Tip')
                    ->colors([
                        'primary' => 'exam',
                        'danger' => 'surgery',
                        'info' => 'hospitalization',
                        'warning' => 'imaging',
                        'success' => 'lab',
                        'gray' => 'treatment',
                        'secondary' => 'isolation',
                        'purple' => 'recovery',
                        'pink' => 'dental',
                        'orange' => 'ultrasound',
                        'teal' => 'endoscopy',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'exam' => 'Pregledna',
                        'surgery' => 'Operacijska',
                        'hospitalization' => 'Hospitalizacija',
                        'imaging' => 'Slikanje',
                        'lab' => 'Laboratorij',
                        'treatment' => 'Liječenje',
                        'isolation' => 'Izolaacija',
                        'recovery' => 'Oporavak',
                        'dental' => 'Stomatologija',
                        'ultrasound' => 'Ultrazvuk',
                        'endoscopy' => 'Endoskopija',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('capacity')
                    ->label('Kapacitet')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktivna')
                    ->boolean(),
                Tables\Columns\IconColumn::make('requires_sterilization')
                    ->label('Sterilizacija')
                    ->boolean()
                    ->trueIcon('heroicon-o-sparkles')
                    ->trueColor('info'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'exam' => 'Pregledna',
                        'surgery' => 'Operacijska',
                        'hospitalization' => 'Hospitalizacija',
                        'imaging' => 'Slikanje',
                        'lab' => 'Laboratorij',
                        'treatment' => 'Liječenje',
                        'isolation' => 'Izolaacija',
                        'recovery' => 'Oporavak',
                        'dental' => 'Stomatologija',
                        'ultrasound' => 'Ultrazvuk',
                        'endoscopy' => 'Endoskopija',
                    ]),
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
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRooms::route('/'),
            'create' => Pages\CreateRoom::route('/create'),
            'view' => Pages\ViewRoom::route('/{record}'),
            'edit' => Pages\EditRoom::route('/{record}/edit'),
        ];
    }
}
