<?php

namespace Tests\Feature\Filament;

use App\Domain\Messaging\ChannelSettings;
use App\Filament\Practice\Pages\MessagingChannels;
use App\Filament\Practice\Resources\OwnerResource\Pages\ViewOwner;
use App\Models\Organization;
use App\Models\OwnerChannelLinkToken;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/** Spec 008: per-practice channel switches without secrets, and the reception hand-out of a one-time link. */
class MessagingChannelsAdminTest extends TestCase
{
    use PortFixtures;

    private function memberOf(Organization $org, string $role): User
    {
        $user = $this->makeUser('u'.$org->id.$role.'@example.test');
        DB::table('user_organizations')->insert(['user_id' => $user->id, 'organization_id' => $org->id, 'is_default' => true, 'joined_at' => now()]);
        $roleId = DB::table('roles')->where('key', $role)->value('id') ?? DB::table('roles')->insertGetId(['key' => $role, 'name' => $role, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('user_roles')->insert(['user_id' => $user->id, 'organization_id' => $org->id, 'role_id' => $roleId]);

        return $user;
    }

    private function actAs(User $user, Organization $org): void
    {
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('practice'));
        app(TenantContext::class)->setTenant($org);
    }

    private function enableTelegram(): void
    {
        config(['messaging.channels.telegram' => ['enabled' => true, 'bot_token' => 'SECRET-BOT-TOKEN', 'bot_username' => 'moj_bot', 'webhook_secret' => 'SECRET-WEBHOOK', 'api_base' => 'https://tg.example.test', 'timeout' => 5]]);
    }

    #[Test]
    public function onlyAnOrgAdminOpensThePageAndNoSecretIsEverRendered(): void
    {
        $this->enableTelegram();
        $org = $this->makeOrg('A');

        $this->actAs($this->memberOf($org, 'reception'), $org);
        $this->assertFalse(MessagingChannels::canAccess());

        $this->actAs($this->memberOf($org, 'org_admin'), $org);
        $this->assertTrue(MessagingChannels::canAccess());

        $html = Livewire::test(MessagingChannels::class)->html();
        $this->assertStringContainsString('Telegram', $html);
        $this->assertStringNotContainsString('SECRET-BOT-TOKEN', $html);
        $this->assertStringNotContainsString('SECRET-WEBHOOK', $html);
    }

    #[Test]
    public function aPracticeSwitchesAChannelOffAndOnAndItIsAudited(): void
    {
        $org = $this->makeOrg('A');
        $this->actAs($this->memberOf($org, 'org_admin'), $org);

        Livewire::test(MessagingChannels::class)->call('toggle', 'viber');
        $this->assertFalse(app(ChannelSettings::class)->enabledFor($org->id, 'viber'));

        Livewire::test(MessagingChannels::class)->call('toggle', 'viber');
        $this->assertTrue(app(ChannelSettings::class)->enabledFor($org->id, 'viber'));
        $this->assertSame(2, DB::table('audit_logs')->where('event_type', 'organization.channel_setting_changed')->count());
    }

    #[Test]
    public function aPracticeCannotSwitchAnUnknownChannel(): void
    {
        $org = $this->makeOrg('A');
        $this->actAs($this->memberOf($org, 'org_admin'), $org);

        Livewire::test(MessagingChannels::class)->call('toggle', 'carrier-pigeon')->assertStatus(404);
    }

    #[Test]
    public function receptionHandsOutAOneTimeLinkWithAQrAndOnlyTheHashIsStored(): void
    {
        $this->enableTelegram();
        $org = $this->makeOrg('A');
        $owner = $this->makeOwner($org, 'x@example.test');
        $this->actAs($this->memberOf($org, 'org_admin'), $org);

        $component = Livewire::test(ViewOwner::class, ['record' => $owner->getKey()])
            ->callAction('channel_link', ['channel' => 'telegram']);

        $link = $component->get('channelLink');
        $this->assertMatchesRegularExpression('#^https://t\.me/moj_bot\?start=[A-Za-z0-9_-]{32}$#', $link);
        $this->assertStringContainsString('<svg', $component->html());
        $token = substr($link, -32);
        $this->assertStringNotContainsString($token, json_encode(DB::table('owner_channel_link_tokens')->get()));
        $this->assertSame(hash('sha256', $token), OwnerChannelLinkToken::query()->withoutGlobalScopes()->value('token_hash'));
        $this->assertSame(1, DB::table('audit_logs')->where('event_type', 'owner.channel_link_issued')->count());
        $this->assertStringNotContainsString($token, json_encode(DB::table('audit_logs')->pluck('metadata')));
    }

    #[Test]
    public function aChannelTheSwitchedOffPracticeCannotHandOut(): void
    {
        $this->enableTelegram();
        $org = $this->makeOrg('A');
        $owner = $this->makeOwner($org, 'x@example.test');
        $this->actAs($this->memberOf($org, 'org_admin'), $org);
        app(ChannelSettings::class)->set($org->id, 'telegram', false);

        $component = Livewire::test(ViewOwner::class, ['record' => $owner->getKey()])
            ->callAction('channel_link', ['channel' => 'telegram']);

        $this->assertNull($component->get('channelLink'));
        $this->assertSame(0, OwnerChannelLinkToken::query()->withoutGlobalScopes()->count());
    }
}
