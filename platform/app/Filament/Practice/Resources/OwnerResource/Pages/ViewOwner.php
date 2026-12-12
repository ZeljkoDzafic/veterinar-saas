<?php

namespace App\Filament\Practice\Resources\OwnerResource\Pages;

use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use App\Domain\Messaging\ChannelConsent;
use App\Domain\Messaging\ChannelRegistry;
use App\Domain\Messaging\ChannelSettings;
use App\Domain\Messaging\Linking\ChannelLinkService;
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

    protected string $view = 'filament.practice.owner.view-with-channels';

    /** One-time channel link, shown once after "connect a messaging channel" (never stored). */
    public ?string $channelLink = null;

    public ?string $channelLinkChannel = null;

    /** @return array<string, string> channel key => name, for the channels that can be linked right now */
    private function linkableChannels(): array
    {
        $registry = app(ChannelRegistry::class);
        $settings = app(ChannelSettings::class);
        $out = [];
        foreach (ChannelConsent::CHAT as $key) {
            $channel = $registry->linkable($key);
            if ($channel !== null && $channel->webhookReady() && $settings->enabledFor((int) $this->record->organization_id, $key)) {
                $out[$key] = (string) __('messaging.names.'.$key);
            }
        }

        return $out;
    }

    protected function getHeaderWidgets(): array
    {
        return [OwnerPetsWidget::class];
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            Action::make('new_animal')
                ->label('Dodaj životinju')
                ->icon('heroicon-o-plus-circle')
                ->url(fn () => AnimalResource::getUrl('create', ['owner' => $this->record->id])),
            Action::make('channel_link')
                ->label(__('messaging.admin.link_action'))
                ->icon('heroicon-o-link')
                ->visible(fn () => $this->record->anonymized_at === null && OwnerResource::canEdit($this->record))
                ->modalDescription(fn () => $this->linkableChannels() === [] ? __('messaging.admin.link_none') : __('messaging.admin.link_help'))
                ->schema(fn () => [
                    Select::make('channel')->label(__('messaging.admin.link_channel'))
                        ->options($this->linkableChannels())->required(),
                ])
                ->action(function (array $data): void {
                    $key = (string) ($data['channel'] ?? '');
                    $channel = app(ChannelRegistry::class)->linkable($key);
                    if (! array_key_exists($key, $this->linkableChannels()) || $channel === null) {
                        Notification::make()->title(__('messaging.admin.link_unavailable'))->danger()->send();

                        return;
                    }
                    $token = app(ChannelLinkService::class)->issueToken($this->record, $key, auth()->id());
                    $this->channelLink = $channel->deepLink($token);
                    $this->channelLinkChannel = $key;
                }),
            Action::make('marketing_consent')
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
                ->schema([
                    Toggle::make(MarketingConsent::PURPOSE_BIRTHDAY)->label(__('marketing.consent_birthday_label')),
                    Toggle::make(MarketingConsent::PURPOSE_RECALL)->label(__('marketing.consent_recall_label')),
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
