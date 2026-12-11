<?php

namespace App\Filament\Platform\Resources;

use App\Filament\Platform\Resources\DirectoryProfileResource\Pages;
use App\Models\DirectoryProfile;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class DirectoryProfileResource extends Resource
{
    protected static ?string $model = DirectoryProfile::class;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';

    protected static ?string $navigationGroup = 'Imenik';

    protected static ?string $modelLabel = 'profil imenika';

    protected static ?string $pluralModelLabel = 'Profili imenika';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('Naziv')->required()->maxLength(200),
            Forms\Components\Select::make('kind')->label('Vrsta')->options(array_combine(DirectoryProfile::KINDS, DirectoryProfile::KINDS))->required(),
            Forms\Components\Select::make('status')->options(array_combine(DirectoryProfile::STATUSES, DirectoryProfile::STATUSES))->required(),
            Forms\Components\TextInput::make('city')->label('Grad')->required(),
            Forms\Components\TextInput::make('city_slug')->required(),
            Forms\Components\TextInput::make('canton')->label('Kanton'),
            Forms\Components\TextInput::make('address')->label('Adresa'),
            Forms\Components\TextInput::make('phone')->label('Telefon')->tel(),
            Forms\Components\TextInput::make('email')->label('E-pošta')->email(),
            Forms\Components\TextInput::make('website')->label('Web'),
            Forms\Components\TextInput::make('working_hours')->label('Radno vrijeme'),
            Forms\Components\Toggle::make('serves_pets')->label('Kućni ljubimci'),
            Forms\Components\Toggle::make('serves_livestock')->label('Stoka'),
            Forms\Components\Toggle::make('has_emergency')->label('Hitna služba'),
            Forms\Components\Toggle::make('open_weekends')->label('Radi vikendom'),
            Forms\Components\Toggle::make('field_visits')->label('Terenske posjete'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('name')->label('Naziv')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('city')->label('Grad')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('kind')->label('Vrsta'),
            Tables\Columns\TextColumn::make('status')->badge(),
        ])->filters([
            Tables\Filters\SelectFilter::make('status')->options(array_combine(DirectoryProfile::STATUSES, DirectoryProfile::STATUSES)),
        ])->actions([Tables\Actions\EditAction::make()])->defaultSort('name');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDirectoryProfiles::route('/'),
            'edit' => Pages\EditDirectoryProfile::route('/{record}/edit'),
        ];
    }
}
