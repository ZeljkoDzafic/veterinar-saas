<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\ServiceResource\Pages;
use App\Filament\Support\TranslatedResource;
use App\Models\Service;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ServiceResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Service::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?string $navigationGroup = 'Klinika';

    protected static ?int $navigationSort = 6;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Osnovne informacije')
                ->schema([
                    Forms\Components\TextInput::make('code')
                        ->label('Šifra')
                        ->maxLength(50)
                        ->unique(ignoreRecord: true),
                    Forms\Components\TextInput::make('name')
                        ->label('Naziv')
                        ->required(),
                    Forms\Components\Textarea::make('description')
                        ->label('Opis')
                        ->rows(3),
                    Forms\Components\Select::make('type')
                        ->options([
                            'consultation' => 'Konsultacija',
                            'vaccination' => 'Vakcinacija',
                            'surgery' => 'Kirurgija',
                            'hospitalization' => 'Hospitalizacija',
                            'emergency' => 'Hitni slučaj',
                            'imaging' => 'Slikanje',
                            'dental' => 'Stomatologija',
                            'lab' => 'Laboratorij',
                            'telemedicine' => 'Telemedicina',
                            'euthanasia' => 'Eutanazija',
                        ])
                        ->required(),
                    Forms\Components\Select::make('booking_mode')
                        ->label('Način rezervacije')
                        ->options([
                            'direct' => 'Direktno',
                            'indirect' => 'Preko recepcije',
                            'staff_only' => 'Samo osoblje',
                            'emergency' => 'Hitni',
                            'surgery' => 'Kirurgija',
                            'hospitalization' => 'Hospitalizacija',
                        ])
                        ->default('indirect'),
                ])->columns(2),

            Forms\Components\Section::make('Trajanje i buffere')
                ->schema([
                    Forms\Components\TextInput::make('duration_minutes')
                        ->label('Trajanje (min)')
                        ->numeric()
                        ->default(15),
                    Forms\Components\TextInput::make('buffer_before_minutes')
                        ->label('Buffer prije (min)')
                        ->numeric()
                        ->default(5),
                    Forms\Components\TextInput::make('buffer_after_minutes')
                        ->label('Buffer poslije (min)')
                        ->numeric()
                        ->default(5),
                ])->columns(3),

            Forms\Components\Section::make('Resursi i ograničenja')
                ->schema([
                    Forms\Components\KeyValue::make('required_resources')
                        ->label('Obavezni resursi')
                        ->keyLabel('Tip resursa')
                        ->valueLabel('Uloga/ID')
                        ->default(['resource_type' => '', 'resource_id' => '', 'role' => '']),
                    Forms\Components\KeyValue::make('required_practitioner_roles')
                        ->label('Obavezne uloge veterinarstva')
                        ->keyLabel('Uloga')
                        ->valueLabel('Količina'),
                    Forms\Components\KeyValue::make('allowed_species')
                        ->label('Dopuštene vrste')
                        ->keyLabel('Vrsta')
                        ->valueLabel('Dopušteno'),
                    Forms\Components\KeyValue::make('contraindicated_conditions')
                        ->label('Kontraindikacije')
                        ->keyLabel('Stanje')
                        ->valueLabel('Opis'),
                ])->columns(2),

            Forms\Components\Section::make('Postavke')
                ->schema([
                    Forms\Components\Toggle::make('requires_consent')
                        ->label('Zahtijeva pristanko')
                        ->default(false),
                    Forms\Components\Toggle::make('is_active')
                        ->label('Aktivan')
                        ->default(true),
                    Forms\Components\Toggle::make('is_emergency')
                        ->label('Hitna usluga')
                        ->default(false),
                    Forms\Components\Toggle::make('is_surgery')
                        ->label('Kirurška usluga')
                        ->default(false),
                    Forms\Components\Toggle::make('is_hospitalization')
                        ->label('Hospitalizacijska usluga')
                        ->default(false),
                ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Šifra')
                    ->searchable()
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('name')
                    ->label('Naziv')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\BadgeColumn::make('type')
                    ->colors([
                        'primary' => 'consultation',
                        'success' => 'vaccination',
                        'danger' => 'surgery',
                        'info' => 'hospitalization',
                        'warning' => 'emergency',
                        'gray' => 'imaging',
                        'purple' => 'dental',
                        'pink' => 'lab',
                        'secondary' => 'telemedicine',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'consultation' => 'Konsultacija',
                        'vaccination' => 'Vakcinacija',
                        'surgery' => 'Kirurgija',
                        'hospitalization' => 'Hospitalizacija',
                        'emergency' => 'Hitni',
                        'imaging' => 'Slikanje',
                        'dental' => 'Stomatologija',
                        'lab' => 'Laboratorij',
                        'telemedicine' => 'Telemed.',
                        'euthanasia' => 'Eutanazija',
                        default => $state,
                    }),
                Tables\Columns\BadgeColumn::make('booking_mode')
                    ->label('Rezervacija')
                    ->colors([
                        'success' => 'direct',
                        'primary' => 'indirect',
                        'gray' => 'staff_only',
                        'danger' => 'emergency',
                        'warning' => 'surgery',
                        'info' => 'hospitalization',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'direct' => 'Direktno',
                        'indirect' => 'Preko recepcije',
                        'staff_only' => 'Samo osoblje',
                        'emergency' => 'Hitni',
                        'surgery' => 'Kirurgija',
                        'hospitalization' => 'Hospitalizacija',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('duration_minutes')
                    ->label('Trajanje')
                    ->suffix(' min')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktivan')
                    ->boolean(),
                Tables\Columns\IconColumn::make('requires_consent')
                    ->label('Pristanko')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'consultation' => 'Konsultacija',
                        'vaccination' => 'Vakcinacija',
                        'surgery' => 'Kirurgija',
                        'hospitalization' => 'Hospitalizacija',
                        'emergency' => 'Hitni',
                        'imaging' => 'Slikanje',
                        'dental' => 'Stomatologija',
                        'lab' => 'Laboratorij',
                        'telemedicine' => 'Telemedicina',
                        'euthanasia' => 'Eutanazija',
                    ]),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Aktivan'),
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
            'index' => Pages\ListServices::route('/'),
            'create' => Pages\CreateService::route('/create'),
            'view' => Pages\ViewService::route('/{record}'),
            'edit' => Pages\EditService::route('/{record}/edit'),
        ];
    }
}
