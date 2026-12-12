<?php

namespace App\Filament\Platform\Resources;

use Filament\Tables\Columns\TextColumn;
use Filament\Actions\Action;
use DomainException;
use App\Filament\Platform\Resources\DirectoryClaimRequestResource\Pages\ListDirectoryClaimRequests;
use App\Domain\Directory\DirectoryRequests;
use App\Filament\Platform\Resources\DirectoryClaimRequestResource\Pages;
use App\Models\DirectoryClaimRequest;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class DirectoryClaimRequestResource extends Resource
{
    protected static ?string $model = DirectoryClaimRequest::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-key';

    protected static string | \UnitEnum | null $navigationGroup = 'Imenik';

    protected static ?string $modelLabel = 'zahtjev za preuzimanje';

    protected static ?string $pluralModelLabel = 'Zahtjevi za preuzimanje';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('profile.name')->label('Profil')->searchable(),
            TextColumn::make('contact_name')->label('Podnosilac'),
            TextColumn::make('contact_email')->label('E-pošta'),
            TextColumn::make('contact_phone')->label('Telefon'),
            TextColumn::make('method')->label('Provjera')->badge(),
            TextColumn::make('status')->badge(),
            TextColumn::make('created_at')->label('Podnesen')->dateTime('d.m.Y. H:i')->sortable(),
        ])->defaultSort('created_at', 'desc')->recordActions([
            Action::make('approve')->label('Odobri')->color('success')->requiresConfirmation()
                ->visible(fn (DirectoryClaimRequest $r) => in_array($r->status, ['verified', 'pending', 'code_sent'], true))
                ->modalDescription('Kod je potvrđen ili ste ručno provjerili da je podnosilac ovlašten. Kreira se organizacija i nalog.')
                ->action(function (DirectoryClaimRequest $r) {
                    try {
                        app(DirectoryRequests::class)->approve($r, auth()->user(), true);
                        Notification::make()->title('Zahtjev je odobren')->success()->send();
                    } catch (DomainException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    }
                }),
            Action::make('reject')->label('Odbij')->color('danger')->requiresConfirmation()
                ->visible(fn (DirectoryClaimRequest $r) => ! in_array($r->status, ['approved', 'rejected'], true))
                ->action(fn (DirectoryClaimRequest $r) => app(DirectoryRequests::class)->reject($r, auth()->user())),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListDirectoryClaimRequests::route('/')];
    }
}
