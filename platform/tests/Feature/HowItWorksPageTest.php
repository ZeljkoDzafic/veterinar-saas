<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\View\Components\VideoEmbed;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class HowItWorksPageTest extends TestCase
{
    private const LOCALES = ['sr', 'bs', 'hr', 'en', 'sr-Cyrl'];

    /** @return array<string, array{string}> */
    public static function locales(): array
    {
        return array_combine(self::LOCALES, array_map(fn ($l) => [$l], self::LOCALES));
    }

    private function enableVideo(?string $practice = 'dQw4w9WgXcQ', ?string $owner = null): void
    {
        config(['how_it_works.videos.practice.default' => $practice, 'how_it_works.videos.owner.default' => $owner]);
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
        $this->enableVideo(null, null);
        $r = $this->get('/kako-radi')->assertOk();
        $html = (string) $r->getContent();

        $this->assertFalse($r->headers->has('Content-Security-Policy'));
        $this->assertStringContainsString('mv-video-soon', $html);
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringNotContainsString('video-embed.js', $html);
        $this->assertStringNotContainsString('youtube', strtolower($html));
        $this->assertNoExternalResources($html);
    }

    #[Test]
    public function withVideoCspAllowsOnlyYoutubeNocookieFramesAndNothingLoadsBeforeClick(): void
    {
        $this->enableVideo('dQw4w9WgXcQ');
        $r = $this->get('/kako-radi')->assertOk();
        $html = (string) $r->getContent();

        $r->assertHeader('Content-Security-Policy', 'frame-src https://www.youtube-nocookie.com');
        $this->assertStringContainsString('data-video-id="dQw4w9WgXcQ"', $html);
        $this->assertStringContainsString('video-embed.js', $html);
        $this->assertStringContainsString('mv-video-soon', $html, 'the owner video is still unset');
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringNotContainsString('youtube-nocookie.com/embed', $html);
        $this->assertNoExternalResources($html);
    }

    #[Test]
    public function invalidVideoIdIsTreatedAsNoVideo(): void
    {
        $this->enableVideo('"><script>alert(1)</script>');
        $r = $this->get('/kako-radi')->assertOk();

        $this->assertFalse($r->headers->has('Content-Security-Policy'));
        $this->assertStringNotContainsString('<script>alert', (string) $r->getContent());
        $this->assertFalse(VideoEmbed::isValidId('short'));
        $this->assertTrue(VideoEmbed::isValidId('abc_DEF-123'));
    }

    #[Test]
    public function localeSpecificVideoOverridesDefault(): void
    {
        $this->enableVideo('dQw4w9WgXcQ');
        config(['how_it_works.videos.practice.en' => 'aaaaaaaaaaa']);

        $this->assertStringContainsString('data-video-id="aaaaaaaaaaa"', (string) $this->get('/kako-radi?lang=en')->getContent());
        $this->assertStringContainsString('data-video-id="dQw4w9WgXcQ"', (string) $this->get('/kako-radi?lang=sr')->getContent());
    }

    #[Test]
    public function otherPagesNeverGetTheVideoCsp(): void
    {
        $this->enableVideo('dQw4w9WgXcQ');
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
