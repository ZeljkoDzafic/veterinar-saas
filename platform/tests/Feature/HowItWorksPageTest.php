<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\VideoEmbedCsp;
use App\View\Components\VideoEmbed;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class HowItWorksPageTest extends TestCase
{
    private const LOCALES = ['sr', 'bs', 'hr', 'en', 'sr-Cyrl'];

    /** @return array<string, array{string}> */
    public static function locales(): array
    {
        return array_combine(self::LOCALES, array_map(fn ($l) => [$l], self::LOCALES));
    }

    /** @param array<string, string> $ids */
    private function setVideoIds(array $ids): void
    {
        config(['how_it_works.video.ids' => $ids]);
    }

    #[Test]
    #[DataProvider('locales')]
    public function pageRendersInEveryLocale(string $locale): void
    {
        $r = $this->get('/kako-radi?lang='.$locale)->assertOk();
        $html = $r->getContent();

        $r->assertHeader('Content-Language', $locale);
        $this->assertStringContainsString(__('how_it_works.meta_title', [], $locale), html_entity_decode((string) $html));
        $this->assertStringContainsString('rel="canonical"', $html);
        $this->assertStringContainsString('property="og:title"', $html);
        $this->assertStringContainsString('"@type":"HowTo"', $html);
        $this->assertSame(8, substr_count($html, 'class="hiw-shot"'));
        $this->assertStringNotContainsString('how_it_works.', $html, 'missing translation key');
    }

    #[Test]
    public function everyLocaleHasTheSameKeysAndNoLocaleUsesCas(): void
    {
        $keys = fn (string $l) => array_keys(Arr::dot(trans('how_it_works', [], $l)));
        $base = $keys('sr');
        foreach (self::LOCALES as $locale) {
            $this->assertSame($base, $keys($locale), "keys differ in {$locale}");
        }
        $this->assertStringNotContainsStringIgnoringCase(' čas', (string) file_get_contents(lang_path('sr/how_it_works.php')));
    }

    #[Test]
    public function screenshotFilesExistWithDeclaredSizes(): void
    {
        foreach (config('how_it_works.images') as $images) {
            foreach ($images as $image) {
                foreach ([1280, 640] as $w) {
                    $this->assertFileExists(public_path("brand/how-it-works/{$image['name']}-{$w}.webp"));
                }
                $size = getimagesize(public_path("brand/how-it-works/{$image['name']}-1280.webp"));
                $this->assertSame([$image['width'], $image['height']], [$size[0], $size[1]]);
            }
        }
    }

    #[Test]
    public function withoutVideoNoFrameSrcNoScriptNoExternalRequests(): void
    {
        $this->setVideoIds([]);
        $r = $this->get('/kako-radi')->assertOk();
        $html = (string) $r->getContent();

        $this->assertFalse($r->headers->has('Content-Security-Policy'));
        $this->assertStringContainsString('mv-video-soon', $html);
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringNotContainsString('video-embed.js', $html);
        $this->assertStringNotContainsStringIgnoringCase('wistia', $html);
        $this->assertNoExternalResources($html);
    }

    #[Test]
    public function withVideoCspAllowsOnlyTheWistiaFrameHostAndNothingLoadsBeforeClick(): void
    {
        $r = $this->get('/kako-radi?lang=sr')->assertOk();
        $html = (string) $r->getContent();

        $r->assertHeader('Content-Security-Policy', 'frame-src https://fast.wistia.net');
        $this->assertStringContainsString('data-video-id="us4f7lxz9l"', $html);
        $this->assertStringContainsString('data-provider="wistia"', $html);
        $this->assertStringContainsString('video-embed.js', $html);
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringNotContainsString('wistia-player', $html);
        $this->assertStringNotContainsString('fast.wistia.com', $html);
        $this->assertStringNotContainsString('embed/iframe', (string) preg_replace('#<noscript>.*?</noscript>#s', '', $html), 'no embed URL outside <noscript>');
        $this->assertNoExternalResources($html);
        $this->assertStringContainsString('brand/video/moj-veterinar-sr-poster.jpg', $html);

        $js = (string) file_get_contents(public_path('brand/video-embed.js'));
        $this->assertStringContainsString('https://fast.wistia.net/embed/iframe/', $js);
    }

    /** @return array<string, array{string, string}> */
    public static function localeVideo(): array
    {
        return [
            'sr' => ['sr', 'us4f7lxz9l'],
            'sr-Cyrl uses sr' => ['sr-Cyrl', 'us4f7lxz9l'],
            'bs uses sr' => ['bs', 'us4f7lxz9l'],
            'hr uses sr' => ['hr', 'us4f7lxz9l'],
            'en' => ['en', '1entpba5tv'],
        ];
    }

    #[Test]
    #[DataProvider('localeVideo')]
    public function localeSelectsTheVideoWithFallbackToSr(string $locale, string $id): void
    {
        $this->get('/kako-radi?lang='.$locale)->assertOk()->assertSee('data-video-id="'.$id.'"', false);
    }

    #[Test]
    public function unmappedLocaleFallsBackToEnglishAndSlMkAreSupportedByConfig(): void
    {
        config(['how_it_works.video.locale_map' => ['sr' => 'sr', 'sl' => 'sl', 'mk' => 'mk', 'hr' => 'mk']]);

        $this->get('/kako-radi?lang=en')->assertSee('data-video-id="1entpba5tv"', false);
        $this->get('/kako-radi?lang=hr')->assertSee('data-video-id="q0pp5dnu60"', false);
        $this->assertSame(['sr', 'en', 'sl', 'mk'], array_keys(config('how_it_works.video.ids')));
        foreach (config('how_it_works.video.ids') as $lang => $id) {
            $this->assertTrue(VideoEmbed::isValidId($id, 'wistia'), $lang);
            $this->assertFileExists(public_path("brand/video/moj-veterinar-{$lang}-poster.jpg"));
        }
    }

    #[Test]
    public function musicCreditWithLicenceLinkIsShownUnderThePlayer(): void
    {
        $html = html_entity_decode((string) $this->get('/kako-radi?lang=en')->getContent());

        $this->assertStringContainsString('Music: "Wallpaper" (shortened) Kevin MacLeod (incompetech.com), <a href="https://creativecommons.org/licenses/by/4.0/"', $html);
    }

    #[Test]
    public function invalidVideoIdIsTreatedAsNoVideo(): void
    {
        $this->setVideoIds(['sr' => '"><script>alert(1)</script>', 'en' => 'short']);
        $r = $this->get('/kako-radi')->assertOk();

        $this->assertFalse($r->headers->has('Content-Security-Policy'));
        $this->assertStringNotContainsString('<script>alert', (string) $r->getContent());
        $this->assertFalse(VideoEmbed::isValidId('short'));
        $this->assertTrue(VideoEmbed::isValidId('abc_DEF-123'));
        $this->assertTrue(VideoEmbed::isValidId('us4f7lxz9l', 'wistia'));
        $this->assertFalse(VideoEmbed::isValidId('abc_DEF-123', 'wistia'));
        $this->assertFalse(VideoEmbed::isValidId('US4F7LXZ9L', 'wistia'));
    }

    #[Test]
    public function middlewareListsOnlyUsedProvidersAndExtendsExistingPolicy(): void
    {
        $run = function (array $used, ?string $existing): ?string {
            $request = Request::create('/x');
            $request->attributes->set(VideoEmbedCsp::ATTRIBUTE, $used);

            return (new VideoEmbedCsp)->handle($request, function () use ($existing) {
                $response = new Response('ok');
                if ($existing !== null) {
                    $response->headers->set('Content-Security-Policy', $existing);
                }

                return $response;
            })->headers->get('Content-Security-Policy');
        };

        $this->assertSame('frame-src https://www.youtube-nocookie.com https://fast.wistia.net', $run(['youtube' => true, 'wistia' => true], null));
        $this->assertSame('frame-src https://fast.wistia.net', $run(['wistia' => true], null));
        $this->assertSame("default-src 'self'; frame-src https://fast.wistia.net", $run(['wistia' => true], "default-src 'self';"));
        $this->assertSame("frame-src 'none'", $run(['wistia' => true], "frame-src 'none'"));
        $this->assertNull($run([], null));
    }

    #[Test]
    public function otherPagesNeverGetTheVideoCsp(): void
    {
        $this->get('/')->assertOk()->assertHeaderMissing('Content-Security-Policy');
    }

    #[Test]
    public function sitemapAndNavigationListThePage(): void
    {
        $url = route('how-it-works');
        $this->assertSame('/kako-radi', parse_url($url, PHP_URL_PATH));
        $this->assertStringContainsString("<loc>{$url}</loc>", (string) $this->get('/imenik/sitemap.xml')->assertOk()->getContent());

        $home = (string) $this->get('/')->assertOk()->getContent();
        $this->assertGreaterThanOrEqual(2, substr_count($home, 'href="'.$url.'"'), 'nav and footer link');
    }

    private function assertNoExternalResources(string $html): void
    {
        preg_match_all('/<(?:img|script|link|iframe|source)\b[^>]*\b(?:src|href|srcset)="(https?:\/\/[^"]+)"/i', $html, $m);
        $host = parse_url(config('app.url'), PHP_URL_HOST) ?: 'localhost';
        foreach ($m[1] as $u) {
            if (preg_match('/rel="(canonical|alternate)"/', $u)) {
                continue;
            }
            $this->assertSame($host, parse_url($u, PHP_URL_HOST), "external resource: {$u}");
        }
    }
}
