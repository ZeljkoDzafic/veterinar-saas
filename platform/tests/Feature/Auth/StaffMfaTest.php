<?php

namespace Tests\Feature\Auth;

use App\Mail\StaffMfaCodeMail;
use App\Models\Organization;
use App\Models\User;
use App\Support\Auth\OtpStore;
use App\Support\Deploy\DeployChecker;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use PragmaRX\Google2FA\Google2FA;
use Tests\Concerns\UsesRlsRole;
use Tests\TestCase;

/** A-04 (AUDIT S9): staff MFA (email code, optional TOTP), mandatory in production via config. */
class StaffMfaTest extends TestCase
{
    use UsesRlsRole;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['auth.staff_mfa.required' => true]);

        $org = Organization::factory()->create();
        $this->user = User::factory()->create(['email' => 'vet@example.test']);
        DB::table('user_organizations')->insert(['user_id' => $this->user->id, 'organization_id' => $org->id, 'is_default' => true, 'joined_at' => now()]);

        $this->actAsAppRole();
        $this->setDbContext(null);
    }

    /** @return string the code from the mail that was sent */
    private function codeFromMail(): string
    {
        $code = null;
        Mail::assertSent(StaffMfaCodeMail::class, function (StaffMfaCodeMail $mail) use (&$code) {
            $code = $mail->code;

            return $mail->hasTo('vet@example.test');
        });

        return (string) $code;
    }

    #[Test]
    public function panelIsUnreachableWithoutASecondFactorWhenRequired(): void
    {
        $this->actingAs($this->user)->get('/practice')->assertRedirect(route('mfa.challenge'));
    }

    #[Test]
    public function platformPanelAndSwitchEndpointAreGatedToo(): void
    {
        $admin = $this->asOwner(function () {
            $admin = User::factory()->create();
            $roleId = DB::table('roles')->insertGetId(['key' => 'platform_admin', 'name' => 'Platform admin', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('user_roles')->insert(['user_id' => $admin->id, 'role_id' => $roleId]);

            return $admin;
        });
        $this->actingAs($admin)->get('/platform')->assertRedirect(route('mfa.challenge'));
        $this->actingAs($this->user)->get('/platform')->assertForbidden(); // not a platform admin
        $this->actingAs($this->user)->postJson('/organizations/switch', ['organization_id' => 1])->assertForbidden();
    }

    #[Test]
    public function mfaIsOptionalWhenTheFlagIsOff(): void
    {
        config(['auth.staff_mfa.required' => false]);

        $response = $this->actingAs($this->user)->get('/practice');

        $this->assertNotSame(route('mfa.challenge'), $response->headers->get('Location'));
    }

    #[Test]
    public function emailCodeUnlocksThePanelAndIsHashedAtRest(): void
    {
        Mail::fake();
        $this->actingAs($this->user)->get(route('mfa.challenge'))->assertOk()->assertSee('v**');
        $code = $this->codeFromMail();

        $cached = Cache::get('otp:staff_mfa:'.hash('sha256', (string) $this->user->id));
        $this->assertStringStartsWith('$2y$', $cached);
        $this->assertStringNotContainsString($code, $cached);

        $this->post(route('mfa.verify'), ['code' => $code])->assertRedirect();
        $this->assertNotSame(route('mfa.challenge'), $this->get('/practice')->headers->get('Location'));
    }

    #[Test]
    public function wrongCodeIsRejectedAndLocksAfterFiveAttempts(): void
    {
        Mail::fake();
        $this->actingAs($this->user)->get(route('mfa.challenge'));
        $code = $this->codeFromMail();
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('mfa.verify'), ['code' => $wrong])->assertSessionHasErrors('code');
        }
        $this->post(route('mfa.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertSame(route('mfa.challenge'), $this->get('/practice')->headers->get('Location'));
    }

    #[Test]
    public function codeExpiresAndIsSingleUse(): void
    {
        $code = app(OtpStore::class)->issue('staff_mfa', (string) $this->user->id, 10);
        $this->travel(11)->minutes();

        $this->actingAs($this->user)->post(route('mfa.verify'), ['code' => $code])->assertSessionHasErrors('code');

        $fresh = app(OtpStore::class)->issue('staff_mfa', (string) $this->user->id, 10);
        $this->post(route('mfa.verify'), ['code' => $fresh])->assertSessionHasNoErrors();
        $this->assertFalse(app(OtpStore::class)->verify('staff_mfa', (string) $this->user->id, $fresh));
    }

    #[Test]
    public function totpEnrolmentStoresTheSecretEncryptedAndThenReplacesTheEmailCode(): void
    {
        Mail::fake();
        $g = new Google2FA;

        // verify first (email) so the setup page is reachable, then enrol
        $this->actingAs($this->user)->get(route('mfa.challenge'));
        $this->post(route('mfa.verify'), ['code' => $this->codeFromMail()]);

        $this->get(route('mfa.totp'))->assertOk();
        $secret = session('mfa_totp_pending');
        $this->assertNotEmpty($secret);

        $this->post(route('mfa.totp.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post(route('mfa.totp.confirm'), ['code' => $g->getCurrentOtp($secret)])->assertSessionHasNoErrors();

        $raw = $this->asOwner(fn () => DB::table('users')->where('id', $this->user->id)->value('totp_secret'));
        $this->assertNotSame($secret, $raw);
        $this->assertStringNotContainsString($secret, (string) $raw, 'secret is encrypted at rest');
        $this->assertTrue($this->asOwner(fn () => User::find($this->user->id))->hasTotp());

        // new session: TOTP is required, no email is sent
        Mail::fake();
        $this->flushSession();
        $this->actingAs($this->asOwner(fn () => User::find($this->user->id)))->get(route('mfa.challenge'))->assertOk()->assertSee('aplikacije za provjeru');
        Mail::assertNothingSent();
        $this->post(route('mfa.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post(route('mfa.verify'), ['code' => $g->getCurrentOtp($secret)])->assertSessionHasNoErrors();
    }

    #[Test]
    public function deployCheckFailsWhenMfaIsOffInProduction(): void
    {
        config(['app.env' => 'production', 'auth.staff_mfa.required' => false]);
        $this->assertFalse((new DeployChecker)->staffMfa()[0]);

        config(['auth.staff_mfa.required' => true]);
        $this->assertTrue((new DeployChecker)->staffMfa()[0]);
    }

    #[Test]
    public function productionDefaultIsMfaRequired(): void
    {
        $config = require base_path('config/auth.php');
        $this->assertArrayHasKey('staff_mfa', $config);
        $this->assertStringContainsString("env('APP_ENV') === 'production'", file_get_contents(base_path('config/auth.php')));
    }
}
