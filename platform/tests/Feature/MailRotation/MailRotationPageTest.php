<?php

namespace Tests\Feature\MailRotation;

use App\Filament\Platform\Pages\MailRotationPage;
use App\Models\User;
use App\Support\MailRotation\CircuitBreaker;
use App\Support\MailRotation\MessagePriority;
use App\Support\MailRotation\StatsRecorder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Optional Filament part of the port (needs the database for users/roles, unlike the core tests). */
class MailRotationPageTest extends TestCase
{
    private function admin(bool $platformAdmin = true): User
    {
        $user = User::forceCreate([
            'first_name' => 'Plat', 'last_name' => 'Admin', 'email' => ($platformAdmin ? 'padmin' : 'other').'@example.test',
            'password' => bcrypt('password'), 'status' => 'active',
        ]);
        if ($platformAdmin) {
            $roleId = DB::table('roles')->insertGetId(['key' => 'platform_admin', 'name' => 'Platform admin', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('user_roles')->insert(['user_id' => $user->id, 'role_id' => $roleId]);
        }

        return $user;
    }

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'mail_rotation.cache_store' => 'array',
            'mail_rotation.providers' => ['brevo' => [
                'enabled' => true, 'host' => 'smtp.example.test', 'port' => 587, 'encryption' => 'tls', 'username' => 'loginname',
                'password' => 'topsecretpassword', 'from_address' => 'mail@example.test', 'from_name' => 'X',
                'limits' => ['day' => 300], 'weight' => 1, 'priority' => 1,
            ]],
        ]);
        config(['mail_rotation.stats.enabled' => true]);
        Filament::setCurrentPanel(Filament::getPanel('platform'));
    }

    #[Test]
    public function onlyPlatformAdminsCanOpenThePage(): void
    {
        $this->actingAs($this->admin(false));
        $this->assertFalse(MailRotationPage::canAccess());

        $this->actingAs($this->admin());
        $this->assertTrue(MailRotationPage::canAccess());
    }

    #[Test]
    public function pageShowsUsageButNeverTheSecret(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(MailRotationPage::class)
            ->assertSee('brevo')
            ->assertSee('0 / 300')
            ->assertDontSee('topsecretpassword')
            ->assertDontSee('loginname');
    }

    #[Test]
    public function pageShowsThirtyDayHistoryAndChart(): void
    {
        app(StatsRecorder::class)->record('brevo', 'sent', MessagePriority::Normal, 5);
        app(StatsRecorder::class)->record('brevo', 'failed_transient', MessagePriority::Normal, 5);
        $this->actingAs($this->admin());

        Livewire::test(MailRotationPage::class)
            ->assertSee('Zadnjih 30 dana')
            ->assertSee('Poslato: 1, greške: 1')
            ->assertSeeHtml('<svg viewBox="0 0 420 90"')
            ->assertSeeHtml('data-day="'.now('UTC')->format('Y-m-d').'"');
    }

    #[Test]
    public function adminCanSwitchAProviderOffAndOn(): void
    {
        $this->actingAs($this->admin());
        $page = Livewire::test(MailRotationPage::class);

        $page->call('toggleProvider', 'brevo');
        $this->assertTrue(app(CircuitBreaker::class)->isManuallyDisabled('brevo'));
        $page->call('toggleProvider', 'brevo');
        $this->assertFalse(app(CircuitBreaker::class)->isManuallyDisabled('brevo'));
    }

    #[Test]
    public function testMessageGoesToTheAdminsOwnAddressOnly(): void
    {
        config(['mail.mailers.rotating' => ['transport' => 'array']]);
        Mail::purge('rotating');
        $this->actingAs($this->admin());

        Livewire::test(MailRotationPage::class)->call('sendTest');

        $messages = Mail::mailer('rotating')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $to = $messages[0]->getEnvelope()->getRecipients();
        $this->assertCount(1, $to);
        $this->assertSame('padmin@example.test', $to[0]->getAddress());
    }
}
