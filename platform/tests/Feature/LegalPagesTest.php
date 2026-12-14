<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\DataRequestMail;
use App\Support\Legal\LegalPages;
use App\Support\Legal\Subprocessors;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class LegalPagesTest extends TestCase
{
    private const LOCALES = ['sr', 'bs', 'hr', 'en', 'sr-Cyrl'];

    /** @return array<string, array{string, string}> */
    public static function pages(): array
    {
        $out = [];
        foreach (self::LOCALES as $locale) {
            foreach (LegalPages::PATHS as $key => $path) {
                $out["{$locale} {$key}"] = [$locale, $path];
            }
        }

        return $out;
    }

    #[Test]
    #[DataProvider('pages')]
    public function everyPageRendersInEveryLocale(string $locale, string $path): void
    {
        $response = $this->get("/{$path}?lang={$locale}")->assertOk();
        $html = (string) $response->getContent();

        $response->assertHeader('Content-Language', $locale);
        $this->assertStringNotContainsString('legal.pages', $html, 'missing translation key');
        $this->assertStringNotContainsString('legal.sub.', $html, 'missing translation key');
        $this->assertStringNotContainsString('legal.cookies.', $html, 'missing translation key');
        $this->assertStringContainsString('rel="canonical"', $html);
    }

    #[Test]
    public function draftBannerAndNoindexWhileNotReviewed(): void
    {
        config(['legal.reviewed' => false]);

        foreach (LegalPages::PATHS as $path) {
            $html = (string) $this->get("/{$path}")->assertOk()->getContent();
            $this->assertStringContainsString('data-legal-draft-banner', $html);
            $this->assertStringContainsString('Nacrt dokumenta, nije pravno pregledan', $html);
            $this->assertStringContainsString('<meta name="robots" content="noindex,follow">', $html);
        }
    }

    #[Test]
    public function bannerAndNoindexDisappearWhenReviewed(): void
    {
        config(['legal.reviewed' => true]);

        foreach (LegalPages::PATHS as $path) {
            $html = (string) $this->get("/{$path}")->assertOk()->getContent();
            $this->assertStringNotContainsString('data-legal-draft-banner', $html);
            $this->assertStringNotContainsString('noindex', $html);
        }
    }

    #[Test]
    public function lawyerClausesCarryTheVisiblePendingTag(): void
    {
        foreach (['terms', 'privacy', 'dpa'] as $key) {
            $this->get('/'.LegalPages::PATHS[$key])->assertSee('[ČEKA PRAVNI PREGLED]', false);
        }
    }

    #[Test]
    public function allLocalesHaveTheSameKeys(): void
    {
        $keys = fn (string $l) => array_keys(Arr::dot(trans('legal', [], $l)));
        $base = $keys('sr');
        foreach (self::LOCALES as $locale) {
            $this->assertSame($base, $keys($locale), "keys differ in {$locale}");
        }
    }

    #[Test]
    public function legalLinksAreInTheFooterOfPublicPages(): void
    {
        foreach (['/', '/kako-radi', '/imenik', '/vlasnik/zahtjev'] as $url) {
            $html = (string) $this->get($url)->assertOk()->getContent();
            foreach (['uslovi-koristenja', 'politika-privatnosti', 'politika-kolacica'] as $path) {
                $this->assertStringContainsString("/{$path}", $html, "{$url} lacks link to {$path}");
            }
        }
    }

    #[Test]
    public function processorListReflectsConfiguration(): void
    {
        config([
            'mail.default' => 'rotating',
            'mail_rotation.providers.brevo' => ['enabled' => true, 'host' => 'h', 'username' => 'u', 'password' => 'p', 'from_address' => 'a@b.test'],
            'mail_rotation.providers.resend' => ['enabled' => false, 'host' => 'h', 'username' => 'u', 'password' => 'p', 'from_address' => 'a@b.test'],
            'mail_rotation.providers.mailtrap' => ['enabled' => true, 'host' => 'h', 'username' => 'u', 'password' => null, 'from_address' => 'a@b.test'],
            'messaging.channels.telegram' => ['enabled' => true, 'bot_token' => 'x'],
            'messaging.channels.viber' => ['enabled' => false, 'auth_token' => 'x'],
            'messaging.channels.whatsapp' => ['enabled' => false],
            'services.sms.driver' => null,
            'push.enabled' => false,
            'ai.note_draft.enabled' => false,
            'deposits.enabled' => false,
        ]);

        $keys = array_column(Subprocessors::active(), 'key');
        $this->assertContains('brevo', $keys);
        $this->assertContains('telegram', $keys);
        $this->assertNotContains('resend', $keys, 'disabled provider listed');
        $this->assertNotContains('mailtrap', $keys, 'provider without credentials listed');
        $this->assertNotContains('viber', $keys);
        $this->assertNotContains('whatsapp', $keys);
        $this->assertNotContains('infobip', $keys);
        $this->assertNotContains('fcm', $keys);
        $this->assertNotContains('anthropic', $keys);

        $this->get('/obrada-podataka')->assertSee('data-processor="brevo"', false)->assertSee('data-processor="telegram"', false)
            ->assertDontSee('data-processor="viber"', false)->assertDontSee('data-processor="anthropic"', false);

        config(['ai.note_draft.enabled' => true, 'services.anthropic.key' => 'k', 'messaging.channels.viber' => ['enabled' => true, 'auth_token' => 'x']]);
        $this->get('/politika-privatnosti')->assertSee('data-processor="anthropic"', false)->assertSee('data-processor="viber"', false);
    }

    #[Test]
    public function noMailProviderIsListedWhenMailIsLogged(): void
    {
        config(['mail.default' => 'log', 'legal.hosting' => []]);
        $this->assertNotContains('smtp_other', array_column(Subprocessors::active(), 'key'));
    }

    #[Test]
    public function cookiePageListsActuallyUsedCookiesWithoutBanner(): void
    {
        config(['session.cookie' => 'lg_test_session']);

        $this->get('/politika-kolacica')->assertOk()
            ->assertSee('lg_test_session')->assertSee('XSRF-TOKEN')->assertSee('mv-theme')
            ->assertDontSee('analytics', false)->assertDontSee('data-cookie-banner', false);
    }

    #[Test]
    public function imprintShowsCompanyFromEnvironmentConfig(): void
    {
        config(['legal.company.name' => 'Test Firma d.o.o.', 'legal.company.id_number' => '1234567890123', 'legal.privacy_email' => 'privacy@example.test']);

        $this->get('/pravne-informacije')->assertSee('Test Firma d.o.o.')->assertSee('1234567890123')->assertSee('privacy@example.test');
    }

    #[Test]
    public function dataRequestIsMailedToPrivacyAddressAndNotStored(): void
    {
        Mail::fake();
        config(['legal.privacy_email' => 'privacy@example.test']);

        $this->get('/zahtjev-podataka')->assertOk()->assertSee('data-legal-block="request-form"', false);
        $this->post('/zahtjev-podataka', ['kind' => 'access', 'name' => 'Ana', 'contact' => 'ana@example.test', 'details' => 'Molim pristup.'])
            ->assertRedirect('/zahtjev-podataka');
        Mail::assertQueued(DataRequestMail::class, fn (DataRequestMail $m) => $m->hasTo('privacy@example.test') && $m->kind === 'access');
    }

    #[Test]
    public function dataRequestFormIsHiddenWithoutPrivacyAddress(): void
    {
        config(['legal.privacy_email' => null]);

        $this->get('/zahtjev-podataka')->assertOk()->assertDontSee('data-legal-block="request-form"', false);
        $this->post('/zahtjev-podataka', ['kind' => 'access', 'name' => 'Ana', 'contact' => 'ana@example.test', 'details' => 'x'])->assertNotFound();
    }

    #[Test]
    public function sitemapListsLegalPagesOnlyWhenReviewed(): void
    {
        config(['legal.reviewed' => false]);
        $this->get('/imenik/sitemap.xml')->assertOk()->assertDontSee('politika-privatnosti');

        config(['legal.reviewed' => true]);
        $response = $this->get('/imenik/sitemap.xml')->assertOk();
        foreach (LegalPages::PATHS as $path) {
            $response->assertSee("/{$path}", false);
        }
    }

    #[Test]
    public function unknownLegalPathIs404(): void
    {
        $this->get('/pravni-nepostojeci')->assertNotFound();
    }
}
