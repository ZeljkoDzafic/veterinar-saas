<?php

namespace App\Filament\Practice\Resources\FarmResource\Pages;

use App\Domain\Inventory\Exceptions\WithdrawalRuleNotVerifiedException;
use App\Domain\Inventory\WithdrawalService;
use App\Filament\Practice\Resources\FarmResource;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewFarm extends ViewRecord
{
    protected static string $resource = FarmResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),

            // VS-008: potvrdu karence radi ovlašteni veterinar; nepoznata verzija
            // pravila traži eksplicitnu provjeru (potvrđuje se svjesno, uz zapis).
            Actions\Action::make('confirm_withdrawal')
                ->label('Potvrdi karencu')
                ->icon('heroicon-o-shield-check')
                ->color('warning')
                ->form([
                    Forms\Components\TextInput::make('product_key')
                        ->label('Ključ proizvoda (lijek)')
                        ->helperText('Ključ iz kataloga pravila, npr. amoxicillin-15.')
                        ->required(),
                    Forms\Components\TextInput::make('product_name')
                        ->label('Naziv proizvoda'),
                    Forms\Components\TextInput::make('rule_version')
                        ->label('Verzija pravila')
                        ->helperText('Verzija kataloga po kojoj se računa karenca.')
                        ->required(),
                    Forms\Components\DateTimePicker::make('administered_at')
                        ->label('Primijenjeno')
                        ->default(now())
                        ->required(),
                    Forms\Components\TextInput::make('meat_days')
                        ->label('Dani karence — meso')
                        ->helperText('Obavezno samo ako verzija pravila nije u aktivnom katalogu.')
                        ->numeric()
                        ->minValue(0),
                    Forms\Components\TextInput::make('milk_days')
                        ->label('Dani karence — mlijeko')
                        ->numeric()
                        ->minValue(0),
                    Forms\Components\TextInput::make('eggs_days')
                        ->label('Dani karence — jaja')
                        ->numeric()
                        ->minValue(0),
                    Forms\Components\Toggle::make('rule_version_verified')
                        ->label('Provjerio sam pravilo (ako verzija nije u katalogu)')
                        ->default(false),
                    Forms\Components\Textarea::make('notes')
                        ->label('Napomene')
                        ->rows(2),
                ])
                ->action(function (array $data) {
                    try {
                        app(WithdrawalService::class)->confirmWithdrawal(
                            (string) $this->record->organization_id,
                            $this->record,
                            $data,
                            auth()->user(),
                            (bool) ($data['rule_version_verified'] ?? false)
                        );

                        Notification::make()
                            ->title('Karenca je potvrđena')
                            ->success()
                            ->send();
                    } catch (WithdrawalRuleNotVerifiedException $e) {
                        Notification::make()
                            ->title('Karenca nije potvrđena')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }
}
