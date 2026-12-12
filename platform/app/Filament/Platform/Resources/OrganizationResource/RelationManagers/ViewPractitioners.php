<?php

namespace App\Filament\Platform\Resources\OrganizationResource\RelationManagers;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use App\Models\Practitioner;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ViewPractitioners extends RelationManager
{
    protected static string $relationship = 'practitioners';

    protected static ?string $title = 'Zaposlenici';

    protected static string | \BackedEnum | null $icon = 'heroicon-o-user-group';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('first_name')
                ->required(),
            TextInput::make('last_name')
                ->required(),
            TextInput::make('title'),
            Select::make('provider_role')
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
            TextInput::make('license_number')
                ->label('Broj licence'),
            Select::make('license_status')
                ->options([
                    'pending' => 'Na čekanju',
                    'verified' => 'Verificirana',
                    'rejected' => 'Odbijena',
                    'expired' => 'Istekla',
                    'suspended' => 'Suspendovana',
                ])
                ->default('pending'),
            Toggle::make('is_active')
                ->label('Aktivan')
                ->default(true),
            Toggle::make('accepts_emergency')
                ->label('Prihvata hitne slučajeve'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('first_name')
            ->columns([
                TextColumn::make('full_name')
                    ->label('Ime i prezime')
                    ->getStateUsing(fn (Practitioner $record) => $record->getFullName())
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(),
                BadgeColumn::make('provider_role')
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
                TextColumn::make('license_number')
                    ->label('Licenca')
                    ->searchable()
                    ->placeholder('—'),
                BadgeColumn::make('license_status')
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
                IconColumn::make('is_active')
                    ->label('Aktivan')
                    ->boolean(),
                IconColumn::make('accepts_emergency')
                    ->label('Hitne')
                    ->boolean()
                    ->trueIcon('heroicon-o-exclamation-triangle')
                    ->trueColor('danger'),
            ])
            ->filters([
                SelectFilter::make('provider_role')
                    ->options([
                        'vet' => 'Veterinar',
                        'vet_technician' => 'Vet. tehničar',
                        'surgeon' => 'Kirurg',
                        'anesthesiologist' => 'Anesteziolog',
                        'specialist' => 'Specijalista',
                        'reception' => 'Recepcija',
                        'manager' => 'Menadžer',
                    ]),
                SelectFilter::make('license_status')
                    ->options([
                        'pending' => 'Na čekanju',
                        'verified' => 'Verificirana',
                        'rejected' => 'Odbijena',
                        'expired' => 'Istekla',
                        'suspended' => 'Suspendovana',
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
            ]);
    }
}
