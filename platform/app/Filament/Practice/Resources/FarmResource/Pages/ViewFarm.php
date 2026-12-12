<?php

namespace App\Filament\Practice\Resources\FarmResource\Pages;

use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Textarea;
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
            EditAction::make(),

            // VS-008: potvrdu karence radi ovlašteni veterinar; nepoznata verzija
            // pravila traži eksplicitnu provjeru (potvrđuje se svjesno, uz zapis).
            Action::make('confirm_withdrawal')
                ->label('Potvrdi karencu')
                ->icon('heroicon-o-shield-check')
                ->color('warning')
                ->schema([
                    TextInput::make('product_key')
                        ->label('Ključ proizvoda (lijek)')
                        ->helperText('Ključ iz kataloga pravila, npr. amoxicillin-15.')
                        ->required(),
                    TextInput::make('product_name')
                        ->label('Naziv proizvoda'),
                    TextInput::make('rule_version')
                        ->label('Verzija pravila')
                        ->helperText('Verzija kataloga po kojoj se računa karenca.')
                        ->required(),
                    DateTimePicker::make('administered_at')
                        ->label('Primijenjeno')
                        ->default(now())
                        ->required(),
                    TextInput::make('meat_days')
                        ->label('Dani karence — meso')
                        ->helperText('Obavezno samo ako verzija pravila nije u aktivnom katalogu.')
                        ->numeric()
                        ->minValue(0),
                    TextInput::make('milk_days')
                        ->label('Dani karence — mlijeko')
                        ->numeric()
                        ->minValue(0),
                    TextInput::make('eggs_days')
                        ->label('Dani karence — jaja')
                        ->numeric()
                        ->minValue(0),
                    Toggle::make('rule_version_verified')
                        ->label('Provjerio sam pravilo (ako verzija nije u katalogu)')
                        ->default(false),
                    Textarea::make('notes')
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
