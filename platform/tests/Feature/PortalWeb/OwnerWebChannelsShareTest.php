<?php

namespace Tests\Feature\PortalWeb;

use App\Domain\Messaging\ChannelConsent;
use App\Domain\Messaging\Linking\ChannelLinkService;
use App\Jobs\DeliverPortalOtp;
use App\Models\Animal;
use App\Models\Organization;
use App\Models\Owner;
use App\Support\Tenancy\SystemContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\DeterministicThrottle;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\OwnerPortalHttp;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/** C-12 (owner links / unlinks a chat channel) and W-16 (owner shares a record from the web), as the runtime role. */
class OwnerWebChannelsShareTest extends TestCase
{
    use DeterministicThrottle;
    use OwnerPortalHttp;
    use PortFixtures;
    use UsesRlsRole;

    private Organization $org;

    private Organization $orgB;

    private Owner $owner;

    private Owner $other;

    private Animal $pet;

    private Animal $otherPet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->isolateThrottleAndClock();
        config(['messaging.channels.telegram' => ['enabled' => true, 'bot_token' => 'tg-token', 'bot_username' => 'moj_bot', 'webhook_secret' => 'whsec', 'api_base' => 'https://tg.example.test', 'timeout' => 5]]);

        $this->org = $this->makeOrg('Ambulanta Kanal');
        $this->orgB = $this->makeOrg('Ambulanta Primalac');
        $this->owner = $this->makeOwner($this->org, 'k@example.test', 'Kana');
        $this->owner->update(['phone' => '+38761333333']);
        $this->other = $this->makeOwner($this->org, 'o2@example.test', 'Ognjen');
        $this->other->update(['phone' => '+38761444444']);
        $this->pet = $this->makeAnimal($this->org, $this->owner, 'Reks');
        $this->otherPet = $this->makeAnimal($this->org, $this->other, 'Tudja');

        $this->actAsAppRole();
        $this->setDbContext(null);
        Queue::fake();
        $this->post('/moj-portal/prijava', ['phone' => '+38761333333']);
        $code = null;
        Queue::assertPushed(DeliverPortalOtp::class, function (DeliverPortalOtp $j) use (&$code) {
            $code = $j->code;

            return true;
        });
        $this->post('/moj-portal/prijava/kod', ['code' => $code])->assertRedirect('/moj-portal');
    }

    #[Test]
    public function theOwnerLinksTelegramThroughAOneTimeLinkAndConsentOnlyFollowsTheWebhook(): void
    {
        $this->get('/moj-portal/kanali')->assertOk()->assertSee('data-testid="channel-telegram"', false)->assertDontSee('data-testid="channel-viber"', false);

        $response = $this->post('/moj-portal/kanali/telegram')->assertRedirect('/moj-portal/kanali');
        $link = session('channel_link');
        $this->assertSame('telegram', $link['channel']);
        $this->assertStringStartsWith('https://t.me/moj_bot?start=', $link['deep_link']);
        $token = substr($link['deep_link'], strlen('https://t.me/moj_bot?start='));

        $page = $this->get('/moj-portal/kanali')->assertOk();
        // the one-time link was flashed for one request only
        $this->assertNull(session('channel_link'));
        $row = $this->asOwner(fn () => DB::table('owner_channel_link_tokens')->where('owner_id', $this->owner->id)->first());
        $this->assertSame(hash('sha256', $token), $row->token_hash, 'only the hash is stored');
        $this->assertNull(ChannelConsent::get($this->asOwner(fn () => Owner::query()->withoutGlobalScopes()->find($this->owner->id)), 'telegram'), 'no consent before the provider confirms');

        // the verified webhook completes the link
        $this->actAsOwnerRole();
        SystemContext::run(fn () => app(ChannelLinkService::class)->complete('telegram', $token, '4711'));
        $this->actAsAppRole();
        $this->setDbContext(null);

        $this->get('/moj-portal/kanali')->assertOk()->assertSee(__('messaging.owner.linked'))->assertSee(__('messaging.owner.unlink'));
        $this->assertTrue(ChannelConsent::get($this->asOwner(fn () => Owner::query()->withoutGlobalScopes()->find($this->owner->id)), 'telegram'));

        $this->delete('/moj-portal/kanali/telegram')->assertRedirect('/moj-portal/kanali')->assertSessionHas('status');
        $after = $this->asOwner(fn () => [
            DB::table('owner_channel_links')->where('owner_id', $this->owner->id)->value('status'),
            json_decode((string) DB::table('owners')->where('id', $this->owner->id)->value('preferences'), true)['consent_channels']['telegram'],
            DB::table('audit_logs')->whereIn('event_type', ['portal.channel_link_requested', 'portal.channel_unlinked', 'owner.channel_stopped'])->count(),
        ]);
        $this->assertSame('stopped', $after[0]);
        $this->assertFalse($after[1], 'consent withdrawn on unlink');
        $this->assertSame(3, $after[2]);
    }

    #[Test]
    public function aChannelThatIsNotReadyUnknownOrAnotherOwnersLinkIsNotReachable(): void
    {
        $this->post('/moj-portal/kanali/viber')->assertSessionHasErrors('action'); // flag off
        $this->post('/moj-portal/kanali/sms')->assertSessionHasErrors('action'); // not a chat channel
        $this->assertSame(0, $this->asOwner(fn () => DB::table('owner_channel_link_tokens')->count()));

        // an active link of ANOTHER owner of the same practice is invisible and cannot be stopped from here
        $this->asOwner(fn () => DB::table('owner_channel_links')->insert([
            'organization_id' => $this->org->id, 'owner_id' => $this->other->id, 'channel' => 'telegram', 'external_id' => encrypt('9'), 'external_hash' => 'x', 'status' => 'active', 'linked_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]));
        $this->delete('/moj-portal/kanali/telegram')->assertRedirect();
        $this->assertSame('active', $this->asOwner(fn () => DB::table('owner_channel_links')->where('owner_id', $this->other->id)->value('status')));
    }

    #[Test]
    public function theApiShowsStateOnlyNeverChatIdsOrTokens(): void
    {
        $headers = $this->bearer($this->owner);
        $this->postJson('/api/portal/channels/telegram/link', [], $headers)->assertCreated()->assertHeader('Cache-Control', 'no-store, private');

        $overview = $this->getJson('/api/portal/channels', $headers)->assertOk();
        $telegram = collect($overview->json('data'))->firstWhere('channel', 'telegram');
        $this->assertTrue($telegram['available']);
        $this->assertFalse($telegram['linked']);
        $this->assertNotNull($telegram['pending_until']);
        $this->assertStringNotContainsString('external', $overview->getContent());
        $this->assertStringNotContainsString('token', strtolower($overview->getContent()));

        $this->deleteJson('/api/portal/channels/telegram', [], $headers)->assertOk();
        $this->assertSame(0, $this->asOwner(fn () => DB::table('owner_channel_link_tokens')->where('owner_id', $this->owner->id)->count()), 'a pending token dies with the unlink');
        $this->getJson('/api/portal/channels')->assertUnauthorized();
    }

    #[Test]
    public function theOwnerSharesAPetFromTheWebWithAnExpiryAndCannotShareAForeignPetOrAnUnlistedPractice(): void
    {
        $this->asOwner(fn () => DB::table('directory_listings')->insert(['organization_id' => $this->orgB->id, 'slug' => 'dir-b', 'status' => 'published', 'created_at' => now(), 'updated_at' => now()]));
        $this->get('/moj-portal/saglasnosti')->assertOk()->assertSee('data-testid="share-form"', false)->assertSee('Reks')->assertDontSee('Tudja');

        $ok = ['animal_id' => $this->pet->id, 'recipient_practice' => $this->orgB->slug, 'categories' => ['vaccinations', 'clinical_record'], 'purpose' => 'second_opinion', 'days' => 30];
        $this->post('/moj-portal/saglasnosti/dijeli', $ok)->assertRedirect('/moj-portal/saglasnosti')->assertSessionHas('status');
        $rows = $this->asOwner(fn () => DB::table('consents')->get());
        $this->assertCount(2, $rows);
        foreach ($rows as $row) {
            $this->assertNotNull($row->expires_at);
            $this->assertSame($this->pet->id, (int) $row->animal_id);
        }

        // foreign pet, unlisted practice, bad purpose, expiry too long: nothing more is created
        $this->post('/moj-portal/saglasnosti/dijeli', ['animal_id' => $this->otherPet->id] + $ok)->assertSessionHasErrors('action');
        $this->post('/moj-portal/saglasnosti/dijeli', ['recipient_practice' => $this->org->slug] + $ok)->assertSessionHasErrors('action');
        $this->post('/moj-portal/saglasnosti/dijeli', ['recipient_practice' => 'ne-postoji'] + $ok)->assertSessionHasErrors('action');
        $this->post('/moj-portal/saglasnosti/dijeli', ['purpose' => 'marketing'] + $ok)->assertSessionHasErrors('purpose');
        $this->post('/moj-portal/saglasnosti/dijeli', ['days' => 400] + $ok)->assertSessionHasErrors('days');
        $this->assertSame(2, $this->asOwner(fn () => DB::table('consents')->count()));
    }
}
