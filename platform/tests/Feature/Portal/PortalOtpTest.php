<?php

namespace Tests\Feature\Portal;

use App\Domain\Messaging\OtpDeliveryChain;
use App\Jobs\DeliverPortalOtp;
use App\Models\Organization;
use App\Models\User;
use App\Support\Sms\NullSmsGateway;
use App\Support\Sms\SmsGateway;
use App\Support\Sms\SmsNotConfiguredException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\TestCase;

/** A-06 (AUDIT S6): hashed, expiring, attempt-limited portal OTP; SMS job fail-closed. */
class PortalOtpTest extends TestCase
{
    use UsesRlsRole;

    private const PHONE = '+38761123456';

    private int $ownerId;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        RateLimiter::clear('x');

        $org = Organization::factory()->create();
        $user = User::factory()->create();
        $this->ownerId = DB::table('owners')->insertGetId([
            'organization_id' => $org->id, 'user_id' => $user->id, 'first_name' => 'Vlasnik', 'last_name' => 'Portala',
            'phone' => self::PHONE, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actAsAppRole();
        $this->setDbContext(null);
    }

    /** @return string the plaintext code that was handed to the SMS job (the only place it exists) */
    private function requestCode(): string
    {
        Queue::fake();
        $this->postJson('/api/portal/auth/otp/send', ['phone' => self::PHONE])->assertOk();
        $code = null;
        Queue::assertPushed(DeliverPortalOtp::class, function (DeliverPortalOtp $job) use (&$code) {
            $code = $job->code;

            return true;
        });

        return (string) $code;
    }

    #[Test]
    public function codeIsStoredHashedNeverInTheDatabaseOrCacheInPlaintext(): void
    {
        $code = $this->requestCode();

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $owner = $this->asOwner(fn () => DB::selectOne('select preferences from owners where id = ?', [$this->ownerId]));
        $this->assertStringNotContainsString($code, (string) $owner->preferences);

        $cached = Cache::get('otp:portal:'.hash('sha256', self::PHONE));
        $this->assertIsString($cached);
        $this->assertStringStartsWith('$2y$', $cached, 'bcrypt hash');
        $this->assertStringNotContainsString($code, $cached);
    }

    #[Test]
    public function correctCodeIssuesATokenAndIsSingleUse(): void
    {
        $code = $this->requestCode();

        $ok = $this->postJson('/api/portal/auth/otp/verify', ['phone' => self::PHONE, 'otp' => $code]);
        $ok->assertOk();
        $this->assertNotEmpty($ok->json('data.token'));

        $this->postJson('/api/portal/auth/otp/verify', ['phone' => self::PHONE, 'otp' => $code])->assertUnauthorized();
    }

    #[Test]
    public function codeExpires(): void
    {
        $code = $this->requestCode();

        $this->travel(11)->minutes();

        $this->postJson('/api/portal/auth/otp/verify', ['phone' => self::PHONE, 'otp' => $code])->assertUnauthorized();
    }

    #[Test]
    public function attemptsAreLimitedEvenForTheCorrectCodeAfterwards(): void
    {
        $code = $this->requestCode();
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/portal/auth/otp/verify', ['phone' => self::PHONE, 'otp' => $wrong]);
        }

        $this->postJson('/api/portal/auth/otp/verify', ['phone' => self::PHONE, 'otp' => $code])->assertUnauthorized();
    }

    #[Test]
    public function unknownPhoneAndWrongCodeAreIndistinguishable(): void
    {
        $this->requestCode();

        $unknown = $this->postJson('/api/portal/auth/otp/verify', ['phone' => '+38700000000', 'otp' => '123456']);
        $wrong = $this->postJson('/api/portal/auth/otp/verify', ['phone' => self::PHONE, 'otp' => '123456']);

        $this->assertSame($unknown->getStatusCode(), $wrong->getStatusCode());
        $this->assertSame($unknown->getContent(), $wrong->getContent());
    }

    #[Test]
    public function sendingForUnknownPhoneLooksTheSameAndQueuesNothing(): void
    {
        Queue::fake();

        $known = $this->postJson('/api/portal/auth/otp/send', ['phone' => self::PHONE]);
        $unknown = $this->postJson('/api/portal/auth/otp/send', ['phone' => '+38700000000']);

        $this->assertSame($known->getContent(), $unknown->getContent());
        Queue::assertPushed(DeliverPortalOtp::class, 1);
    }

    #[Test]
    public function otpRoutesAreReachableWithoutATokenButEverythingElseUnderPortalIsNot(): void
    {
        $this->postJson('/api/portal/auth/otp/send', [])->assertStatus(422);
        $this->getJson('/api/portal/animals')->assertUnauthorized();
        $this->getJson('/api/portal/me')->assertUnauthorized();
    }

    #[Test]
    public function otpJobFailsClosedWithoutAnyChannelAndNeverLogsTheCode(): void
    {
        Log::spy();
        $this->assertInstanceOf(NullSmsGateway::class, app(SmsGateway::class));

        // No channel is switched on: the job ends quietly (audited as undeliverable), it never pretends to have sent.
        $job = new DeliverPortalOtp(self::PHONE, '654321', [$this->ownerId]);
        $this->asOwner(fn () => $job->handle(app(OtpDeliveryChain::class)));
        $job->failed(new SmsNotConfiguredException);

        Log::shouldHaveReceived('warning')->withArgs(function ($message, $context) {
            return ! str_contains(json_encode([$message, $context]), '654321') && ! str_contains(json_encode($context), '38761');
        });
        $this->assertSame(1, $this->asOwner(fn () => DB::table('audit_logs')->where('event_type', 'portal.otp_undeliverable')->count()));
    }

    #[Test]
    public function otpJobSendsThroughTheSmsGatewayOnlyWhenSmsIsSwitchedOn(): void
    {
        config(['services.sms.driver' => 'infobip', 'services.sms.infobip' => ['base_url' => 'https://sms.example.test', 'api_key' => 'k', 'sender' => 'MojVeterinar']]);
        Http::fake(['sms.example.test/*' => Http::response(['ok' => true], 200)]);
        $chain = app(OtpDeliveryChain::class);

        $this->asOwner(fn () => (new DeliverPortalOtp(self::PHONE, '654321', [$this->ownerId]))->handle($chain));
        Http::assertNothingSent(); // SMS_ENABLED defaults to off

        config(['messaging.channels.sms.enabled' => true]);
        $this->asOwner(fn () => (new DeliverPortalOtp(self::PHONE, '654321', [$this->ownerId]))->handle($chain));
        Http::assertSent(fn ($request) => str_contains($request->url(), '/sms/2/text/advanced') && str_contains(json_encode($request->data()), '654321'));
    }

    #[Test]
    public function practiceIsMandatoryWhenTheFlagIsOn(): void
    {
        config(['portal.otp.require_practice' => true]);
        Queue::fake();

        $this->postJson('/api/portal/auth/otp/send', ['phone' => self::PHONE])->assertStatus(422);
        $this->postJson('/api/portal/auth/otp/verify', ['phone' => self::PHONE, 'otp' => '123456'])->assertStatus(422);
        Queue::assertNothingPushed();
    }

    #[Test]
    public function dailySmsCapPerPhoneAnswers429(): void
    {
        config(['portal.otp.daily_limit_per_phone' => 2]);
        Queue::fake();

        foreach ([1, 2] as $i) {
            RateLimiter::clear('portal_otp:'.hash('sha256', self::PHONE));
            $this->postJson('/api/portal/auth/otp/send', ['phone' => self::PHONE])->assertOk();
        }
        RateLimiter::clear('portal_otp:'.hash('sha256', self::PHONE));
        $this->postJson('/api/portal/auth/otp/send', ['phone' => self::PHONE])->assertStatus(429);
        Queue::assertPushed(DeliverPortalOtp::class, 2);
    }
}
