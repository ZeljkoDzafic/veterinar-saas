<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\RoomResource\Pages\CreateRoom;
use App\Filament\Practice\Resources\RoomResource\Pages\EditRoom;
use App\Filament\Practice\Resources\RoomResource\Pages\ListRooms;
use App\Filament\Practice\Resources\RoomResource\Pages\ViewRoom;
use App\Filament\Support\TranslatedResource;
use App\Models\Room;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RoomResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Room::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static string|\UnitEnum|null $navigationGroup = 'Resursi i dostupnost';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Osnovne informacije')
                ->schema([
                    TextInput::make('name')
                        ->label('Naziv')
                        ->required(),
                    Select::make('type')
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
                    TextInput::make('capacity')
                        ->label('Kapacitet')
                        ->numeric()
                        ->default(1),
                    KeyValue::make('equipment')
                        ->label('Oprema')
                        ->keyLabel('Oprema')
                        ->valueLabel('Količina/Detalji'),
                ])->columns(2),

            Section::make('Postavke')
                ->schema([
                    Toggle::make('is_active')
                        ->label('Aktivna')
                        ->default(true),
                    Toggle::make('requires_sterilization')
                        ->label('Zahtijeva sterilizaciju')
                        ->default(false),
                    TextInput::make('sterilization_duration_minutes')
                        ->label('Trajanje sterilizacije (min)')
                        ->numeric()
                        ->default(30),
                    KeyValue::make('settings')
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
                TextColumn::make('name')
                    ->label('Naziv')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('type')
                    ->label('Tip')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'exam' => 'primary',
                        'surgery' => 'danger',
                        'hospitalization' => 'info',
                        'imaging' => 'warning',
                        'lab' => 'success',
                        'treatment' => 'gray',
                        'isolation' => 'gray',
                        'recovery' => 'purple',
                        'dental' => 'pink',
                        'ultrasound' => 'orange',
                        'endoscopy' => 'teal',
                        default => 'gray',
                    })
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
                TextColumn::make('capacity')
                    ->label('Kapacitet')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktivna')
                    ->boolean(),
                IconColumn::make('requires_sterilization')
                    ->label('Sterilizacija')
                    ->boolean()
                    ->trueIcon('heroicon-o-sparkles')
                    ->trueColor('info'),
            ])
            ->filters([
                SelectFilter::make('type')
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
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRooms::route('/'),
            'create' => CreateRoom::route('/create'),
            'view' => ViewRoom::route('/{record}'),
            'edit' => EditRoom::route('/{record}/edit'),
        ];
    }
}
