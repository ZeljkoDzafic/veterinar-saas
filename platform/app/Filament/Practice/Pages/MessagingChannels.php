<?php

namespace App\Filament\Practice\Pages;

use App\Domain\Messaging\ChannelRegistry;
use App\Domain\Messaging\ChannelSettings;
use App\Domain\Messaging\Purpose;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Filament\Pages\Page;

/**
 * Per-practice switches for the message channels (spec 008). The PLATFORM enables a channel (flag +
 * credentials in the environment); the practice can only switch an enabled channel off for itself. The
 * page shows readiness (ready / not configured), never a key, token or secret. Org admins only.
 */
class MessagingChannels extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static string | \UnitEnum | null $navigationGroup = 'Dokumenti i komunikacija';

    protected static ?int $navigationSort = 91;

    protected string $view = 'filament.practice.pages.messaging-channels';

    protected static ?string $slug = 'kanali-poruka';

    public static function getNavigationLabel(): string
    {
        return __('messaging.admin.nav');
    }

    public function getTitle(): string
    {
        return __('messaging.admin.title');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();
        $organizationId = app(TenantContext::class)->getTenantId();

        return $user instanceof User && $organizationId !== null
            && $user->hasRoleInOrganization('org_admin', (int) $organizationId);
    }

    /** @return list<array{key: string, name: string, platform_ready: bool, enabled: bool}> */
    public function channels(): array
    {
        $registry = app(ChannelRegistry::class);
        $settings = app(ChannelSettings::class);
        $out = [];
        foreach (ChannelRegistry::KEYS as $key) {
            $channel = $registry->get($key);
            $out[] = [
                'key' => $key,
                'name' => (string) __('messaging.names.'.$key),
                'platform_ready' => $channel->available(Purpose::Otp) || $channel->available(Purpose::Reminder),
                'enabled' => $settings->enabledFor($this->organizationId(), $key),
            ];
        }

        return $out;
    }

    public function toggle(string $channel, ChannelSettings $settings): void
    {
        abort_unless(in_array($channel, ChannelRegistry::KEYS, true), 404);
        $settings->set($this->organizationId(), $channel, ! $settings->enabledFor($this->organizationId(), $channel), auth()->id());
    }

    private function organizationId(): int
    {
        $id = app(TenantContext::class)->getTenantId();
        abort_if($id === null, 403);

        return (int) $id;
    }
}
