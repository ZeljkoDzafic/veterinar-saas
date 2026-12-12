<?php

namespace App\Filament\Platform\Resources;

use Filament\Tables\Columns\TextColumn;
use Filament\Actions\Action;
use App\Filament\Platform\Resources\DirectoryCorrectionRequestResource\Pages\ListDirectoryCorrectionRequests;
use App\Domain\Directory\DirectoryRequests;
use App\Filament\Platform\Resources\DirectoryCorrectionRequestResource\Pages;
use App\Models\DirectoryCorrectionRequest;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class DirectoryCorrectionRequestResource extends Resource
{
    protected static ?string $model = DirectoryCorrectionRequest::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-pencil-square';

    protected static string | \UnitEnum | null $navigationGroup = 'Imenik';

    protected static ?string $modelLabel = 'zahtjev za ispravku';

    protected static ?string $pluralModelLabel = 'Zahtjevi za ispravku i uklanjanje';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('profile.name')->label('Profil')->searchable(),
            TextColumn::make('kind')->label('Vrsta')->badge(),
            TextColumn::make('message')->label('Poruka')->limit(80)->wrap(),
            TextColumn::make('contact_email')->label('E-pošta'),
            TextColumn::make('status')->badge(),
            TextColumn::make('created_at')->label('Podnesen')->dateTime('d.m.Y. H:i')->sortable(),
        ])->defaultSort('created_at', 'desc')->recordActions([
            Action::make('apply')->label('Primijenjeno')->color('success')->visible(fn ($r) => $r->status === 'open')
                ->action(fn (DirectoryCorrectionRequest $r) => app(DirectoryRequests::class)->resolveCorrection($r, auth()->user(), true)),
            Action::make('dismiss')->label('Odbaci (vrati profil)')->color('gray')->visible(fn ($r) => $r->status === 'open')
                ->action(fn (DirectoryCorrectionRequest $r) => app(DirectoryRequests::class)->resolveCorrection($r, auth()->user(), false)),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListDirectoryCorrectionRequests::route('/')];
    }
}
