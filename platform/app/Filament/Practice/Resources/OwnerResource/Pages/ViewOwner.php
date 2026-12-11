<?php

namespace App\Filament\Practice\Resources\OwnerResource\Pages;

use App\Domain\Notifications\Marketing\MarketingConsentService;
use App\Filament\Practice\Resources\AnimalResource;
use App\Filament\Practice\Resources\OwnerResource;
use App\Filament\Practice\Resources\OwnerResource\Widgets\OwnerPetsWidget;
use App\Models\MarketingConsent;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewOwner extends ViewRecord
{
    protected static string $resource = OwnerResource::class;

    protected function getHeaderWidgets(): array
    {
        return [OwnerPetsWidget::class];
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\Action::make('new_animal')
                ->label('Dodaj životinju')
                ->icon('heroicon-o-plus-circle')
                ->url(fn () => AnimalResource::getUrl('create', ['owner' => $this->record->id])),
            Actions\Action::make('marketing_consent')
                ->label(__('marketing.consent_section'))
                ->icon('heroicon-o-envelope')
                ->visible(fn () => $this->record->anonymized_at === null)
                ->modalDescription(__('marketing.consent_help'))
                ->fillForm(function () {
                    $consents = app(MarketingConsentService::class);

                    return [
                        MarketingConsent::PURPOSE_BIRTHDAY => $consents->has($this->record, MarketingConsent::PURPOSE_BIRTHDAY),
                        MarketingConsent::PURPOSE_RECALL => $consents->has($this->record, MarketingConsent::PURPOSE_RECALL),
                    ];
                })
                ->form([
                    Forms\Components\Toggle::make(MarketingConsent::PURPOSE_BIRTHDAY)->label(__('marketing.consent_birthday_label')),
                    Forms\Components\Toggle::make(MarketingConsent::PURPOSE_RECALL)->label(__('marketing.consent_recall_label')),
                ])
                ->action(function (array $data): void {
                    $consents = app(MarketingConsentService::class);
                    $userId = auth()->id();

                    foreach ([MarketingConsent::PURPOSE_BIRTHDAY, MarketingConsent::PURPOSE_RECALL] as $purpose) {
                        if ($data[$purpose] ?? false) {
                            $consents->grant($this->record, $purpose, MarketingConsent::SOURCE_PRACTICE, $userId);
                        } else {
                            $consents->revoke($this->record, $purpose, MarketingConsent::SOURCE_PRACTICE, $userId);
                        }
                    }

                    Notification::make()->title(__('marketing.consent_saved'))->success()->send();
                }),
        ];
    }
}
