<?php

namespace App\Filament\Platform\Resources\OrganizationResource\RelationManagers;

use App\Models\Practitioner;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ViewPractitioners extends RelationManager
{
    protected static string $relationship = 'practitioners';

    protected static ?string $title = 'Zaposlenici';

    protected static ?string $icon = 'heroicon-o-user-group';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('first_name')
                ->required(),
            Forms\Components\TextInput::make('last_name')
                ->required(),
            Forms\Components\TextInput::make('title'),
            Forms\Components\Select::make('provider_role')
                ->options([
                    'vet' => 'Veterinar',
                    'vet_technician' => 'Veterinarski tehničar',
                    'surgeon' => 'Kirurg',
                    'anesthesiologist' => 'Anesteziolog',
                    'specialist' => 'Specijalista',
                    'reception' => 'Recepcija',
                    'manager' => 'Menadžer',
                ])
                ->required(),
            Forms\Components\TextInput::make('license_number')
                ->label('Broj licence'),
            Forms\Components\Select::make('license_status')
                ->options([
                    'pending' => 'Na čekanju',
                    'verified' => 'Verificirana',
                    'rejected' => 'Odbijena',
                    'expired' => 'Istekla',
                    'suspended' => 'Suspendovana',
                ])
                ->default('pending'),
            Forms\Components\Toggle::make('is_active')
                ->label('Aktivan')
                ->default(true),
            Forms\Components\Toggle::make('accepts_emergency')
                ->label('Prihvata hitne slučajeve'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('first_name')
            ->columns([
                Tables\Columns\TextColumn::make('full_name')
                    ->label('Ime i prezime')
                    ->getStateUsing(fn (Practitioner $record) => $record->getFullName())
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('provider_role')
                    ->label('Uloga')
                    ->colors([
                        'primary' => 'vet',
                        'info' => 'vet_technician',
                        'warning' => 'surgeon',
                        'danger' => 'anesthesiologist',
                        'success' => 'specialist',
                        'gray' => 'reception',
                        'purple' => 'manager',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'vet' => 'Veterinar',
                        'vet_technician' => 'Vet. tehničar',
                        'surgeon' => 'Kirurg',
                        'anesthesiologist' => 'Anesteziolog',
                        'specialist' => 'Specijalista',
                        'reception' => 'Recepcija',
                        'manager' => 'Menadžer',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('license_number')
                    ->label('Licenca')
                    ->searchable()
                    ->placeholder('—'),
                Tables\Columns\BadgeColumn::make('license_status')
                    ->label('Status licence')
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'verified',
                        'danger' => 'rejected',
                        'gray' => 'expired',
                        'secondary' => 'suspended',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Na čekanju',
                        'verified' => 'Verificirana',
                        'rejected' => 'Odbijena',
                        'expired' => 'Istekla',
                        'suspended' => 'Suspendovana',
                        default => $state,
                    }),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktivan')
                    ->boolean(),
                Tables\Columns\IconColumn::make('accepts_emergency')
                    ->label('Hitne')
                    ->boolean()
                    ->trueIcon('heroicon-o-exclamation-triangle')
                    ->trueColor('danger'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('provider_role')
                    ->options([
                        'vet' => 'Veterinar',
                        'vet_technician' => 'Vet. tehničar',
                        'surgeon' => 'Kirurg',
                        'anesthesiologist' => 'Anesteziolog',
                        'specialist' => 'Specijalista',
                        'reception' => 'Recepcija',
                        'manager' => 'Menadžer',
                    ]),
                Tables\Filters\SelectFilter::make('license_status')
                    ->options([
                        'pending' => 'Na čekanju',
                        'verified' => 'Verificirana',
                        'rejected' => 'Odbijena',
                        'expired' => 'Istekla',
                        'suspended' => 'Suspendovana',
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
            ]);
    }
}
