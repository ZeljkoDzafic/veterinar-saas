<?php

namespace App\Filament\Platform\Resources;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\EditAction;
use App\Filament\Platform\Resources\DirectoryProfileResource\Pages\ListDirectoryProfiles;
use App\Filament\Platform\Resources\DirectoryProfileResource\Pages\EditDirectoryProfile;
use App\Filament\Platform\Resources\DirectoryProfileResource\Pages;
use App\Models\DirectoryProfile;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class DirectoryProfileResource extends Resource
{
    protected static ?string $model = DirectoryProfile::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-map-pin';

    protected static string | \UnitEnum | null $navigationGroup = 'Imenik';

    protected static ?string $modelLabel = 'profil imenika';

    protected static ?string $pluralModelLabel = 'Profili imenika';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Naziv')->required()->maxLength(200),
            Select::make('kind')->label('Vrsta')->options(array_combine(DirectoryProfile::KINDS, DirectoryProfile::KINDS))->required(),
            Select::make('status')->options(array_combine(DirectoryProfile::STATUSES, DirectoryProfile::STATUSES))->required(),
            TextInput::make('city')->label('Grad')->required(),
            TextInput::make('city_slug')->required(),
            TextInput::make('canton')->label('Kanton'),
            TextInput::make('address')->label('Adresa'),
            TextInput::make('phone')->label('Telefon')->tel(),
            TextInput::make('email')->label('E-pošta')->email(),
            TextInput::make('website')->label('Web'),
            TextInput::make('working_hours')->label('Radno vrijeme'),
            Toggle::make('serves_pets')->label('Kućni ljubimci'),
            Toggle::make('serves_livestock')->label('Stoka'),
            Toggle::make('has_emergency')->label('Hitna služba'),
            Toggle::make('open_weekends')->label('Radi vikendom'),
            Toggle::make('field_visits')->label('Terenske posjete'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Naziv')->searchable()->sortable(),
            TextColumn::make('city')->label('Grad')->searchable()->sortable(),
            TextColumn::make('kind')->label('Vrsta'),
            TextColumn::make('status')->badge(),
        ])->filters([
            SelectFilter::make('status')->options(array_combine(DirectoryProfile::STATUSES, DirectoryProfile::STATUSES)),
        ])->recordActions([EditAction::make()])->defaultSort('name');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDirectoryProfiles::route('/'),
            'edit' => EditDirectoryProfile::route('/{record}/edit'),
        ];
    }
}
