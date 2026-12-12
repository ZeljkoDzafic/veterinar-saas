<?php

namespace Tests\Feature\PortalWeb;

use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Spec 007: installable PWA (manifest, service worker, offline shell), translations and contrast of the portal. */
class OwnerWebPwaTest extends TestCase
{
    private const LOCALES = ['sr', 'bs', 'hr', 'en', 'sr-Cyrl'];

    private static function lum(string $hex): float
    {
        $c = array_map(fn ($v) => hexdec($v) / 255, str_split(ltrim($hex, '#'), 2));
        $c = array_map(fn ($v) => $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4, $c);

        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }

    private static function contrast(string $a, string $b): float
    {
        [$l1, $l2] = [self::lum($a), self::lum($b)];

        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    }

    // ------------------------------------------------------------------ manifest

    #[Test]
    public function manifestIsValidScopedAndInstallable(): void
    {
        $res = $this->get('/moj-portal/manifest.webmanifest')->assertOk();
        $this->assertStringContainsString('application/manifest+json', (string) $res->headers->get('Content-Type'));
        $this->assertEmpty($res->headers->getCookies(), 'the manifest must not start a session');

        $m = json_decode((string) $res->getContent(), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('Moj Veterinar', $m['name']);
        $this->assertSame('standalone', $m['display']);
        $this->assertSame('/moj-portal/', $m['scope']);
        $this->assertStringStartsWith($m['scope'], $m['start_url']);
        $this->assertMatchesRegularExpression('/^#[0-9A-Fa-f]{6}$/', $m['theme_color']);
        $this->assertMatchesRegularExpression('/^#[0-9A-Fa-f]{6}$/', $m['background_color']);
        $this->assertSame('#1F4D3A', $m['theme_color'], 'forest green brand colour');
        $this->assertSame('sr', $m['lang']);

        $sizes = [];
        foreach ($m['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')), $icon['src']);
            $sizes[$icon['purpose'].':'.$icon['sizes']] = true;
        }
        $this->assertArrayHasKey('any:192x192', $sizes);
        $this->assertArrayHasKey('any:512x512', $sizes);
        $this->assertArrayHasKey('maskable:512x512', $sizes);

        foreach ($m['shortcuts'] as $shortcut) {
            $this->assertStringStartsWith($m['scope'], $shortcut['url']);
            $this->assertNotSame('', $shortcut['name']);
        }
        $this->assertCount(4, $m['shortcuts'], 'pets and farmers entry points in one app');
        $this->assertStringNotContainsString('Set-Cookie', $res->headers->__toString());
    }

    #[Test]
    public function iconFilesHaveTheDeclaredPixelSizes(): void
    {
        foreach (['icon-192.png' => 192, 'icon-512.png' => 512, 'icon-maskable-512.png' => 512, 'apple-touch-icon.png' => 180] as $file => $px) {
            [$w, $h] = getimagesize(public_path('brand/'.$file));
            $this->assertSame([$px, $px], [$w, $h], $file);
        }
    }

    // ------------------------------------------------------------------ service worker

    #[Test]
    public function serviceWorkerIsServedWithScopeAndNoSession(): void
    {
        $res = $this->get('/moj-portal/sw.js')->assertOk();
        $this->assertStringContainsString('javascript', (string) $res->headers->get('Content-Type'));
        $this->assertSame('/moj-portal/', $res->headers->get('Service-Worker-Allowed'));
        $this->assertStringContainsString('no-cache', (string) $res->headers->get('Cache-Control'));
        $this->assertEmpty($res->headers->getCookies());

        $js = (string) $res->getContent();
        $this->assertStringNotContainsString('__VERSION__', $js);
        $this->assertStringNotContainsString('__SCOPE__', $js);
        $this->assertMatchesRegularExpression("/const VERSION = '[0-9a-f]{12}';/", $js);
        $this->assertStringContainsString("const SCOPE = '/moj-portal/';", $js);
    }

    #[Test]
    public function serviceWorkerPrecachesOnlyExistingStaticFilesAndNeverStoresPortalPagesOrApi(): void
    {
        $js = (string) $this->get('/moj-portal/sw.js')->getContent();

        preg_match('/const PRECACHE = \[(.*?)\];/s', $js, $m);
        preg_match_all("/'([^']+)'/", $m[1], $files);
        $this->assertNotEmpty($files[1]);
        foreach ($files[1] as $file) {
            if ($file === 'OFFLINE_URL') {
                continue;
            }
            $this->assertFileExists(public_path(ltrim($file, '/')), $file.' is precached but missing');
            $this->assertStringNotContainsString('/api/', $file);
            $this->assertDoesNotMatchRegularExpression('#^/moj-portal/(?!offline)#', $file, 'no portal page may be precached');
        }
        $this->assertStringContainsString('OFFLINE_URL,', $js);
        $this->assertStringContainsString("if (request.method !== 'GET') return;", $js);
        $this->assertStringContainsString("url.pathname.startsWith('/api/')", $js);

        // the navigation branch is network only: it must contain no cache write
        preg_match("/request\.mode === 'navigate'.*?return;\s*\}/s", $js, $nav);
        $this->assertNotEmpty($nav);
        $this->assertStringNotContainsString('.put(', $nav[0]);
        $this->assertStringNotContainsString('addAll', $nav[0]);
        // static runtime caching honours no-store and is limited to /brand/
        $this->assertStringContainsString("includes('no-store')", $js);
        $this->assertStringContainsString("url.pathname.startsWith('/brand/')", $js);
    }

    #[Test]
    public function offlinePageIsStaticWithoutSessionOrPersonalData(): void
    {
        $res = $this->get('/moj-portal/offline')->assertOk()->assertSee(__('portal_web.offline.title'));
        $this->assertEmpty($res->headers->getCookies());
        $html = (string) $res->getContent();
        $this->assertStringNotContainsString('_token', $html);
        $this->assertStringNotContainsString('<form', $html);
        $this->assertStringContainsString('noindex', $html);
        $this->assertStringStartsWith("default-src 'self'", (string) $res->headers->get('Content-Security-Policy'));
    }

    #[Test]
    public function installPromptScriptAndStylesExistAndRegisterTheScopedWorker(): void
    {
        $js = File::get(public_path('brand/portal.js'));
        $this->assertStringContainsString("register('/moj-portal/sw.js', { scope: '/moj-portal/' })", $js);
        $this->assertStringContainsString('beforeinstallprompt', $js);
        $this->assertStringContainsString('appinstalled', $js);
        $this->assertStringContainsString('data-install', $js);
        $this->assertStringNotContainsString('localStorage.setItem(\'mv-token', $js);

        $css = File::get(public_path('brand/portal.css'));
        $this->assertStringContainsString('prefers-color-scheme: dark', $css);
        $this->assertStringContainsString('safe-area-inset-bottom', $css);
        $this->assertStringContainsString('prefers-reduced-motion', File::get(public_path('brand/brand.css')));
        $this->assertDoesNotMatchRegularExpression('/\bwidth:\s*\d{4,}px/', $css, 'no fixed wide layout at 360px');
        $this->assertDoesNotMatchRegularExpression('/min-width:\s*(3[6-9]\d|[4-9]\d\d)px/', $css);
    }

    #[Test]
    public function loginPageDeclaresThePwaMetaAndLoadsOnlySameOriginAssets(): void
    {
        $html = (string) $this->get('/moj-portal/prijava')->assertOk()->getContent();
        foreach (['rel="manifest" href="'.url('/moj-portal/manifest.webmanifest').'"', 'name="theme-color" content="#1F4D3A"', 'rel="apple-touch-icon"', 'apple-mobile-web-app-capable',
            'width=device-width, initial-scale=1, viewport-fit=cover', 'name="color-scheme"', 'lang="sr"'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        $this->assertDoesNotMatchRegularExpression('#(src|href)="https?://(?!localhost)#', $html, 'no third party host (fonts included)');
        $this->assertStringContainsString('brand/portal.js', $html);
    }

    // ------------------------------------------------------------------ design

    /** @return array<string, array{string, string}> */
    public static function chipPairs(): array
    {
        $css = (string) file_get_contents(__DIR__.'/../../../public/brand/portal.css');
        preg_match('/:root \{(.*?)\}/s', $css, $light);
        preg_match('/\[data-theme="dark"\] \{(.*?)\}/s', $css, $dark);
        $pairs = [];
        foreach (['light' => $light[1], 'dark' => $dark[1]] as $mode => $block) {
            foreach (['ok', 'warn', 'bad'] as $kind) {
                preg_match("/--pw-{$kind}-bg: (#[0-9A-Fa-f]{6}); --pw-{$kind}-fg: (#[0-9A-Fa-f]{6});/", $block, $m);
                $pairs["$mode $kind chip"] = [$m[2], $m[1]];
            }
        }
        $pairs['light: forest link on cream'] = ['#1F4D3A', '#FBF7F0'];
        $pairs['light: forest link on white card'] = ['#1F4D3A', '#FFFFFF'];
        $pairs['light: warn chip on sand'] = ['#7A3208', '#F3E9D7'];
        $pairs['dark: forest link on dark card'] = ['#8FC7A8', '#122E23'];

        return $pairs;
    }

    #[Test]
    #[DataProvider('chipPairs')]
    public function statusColoursMeetWcagAa(string $fg, string $bg): void
    {
        $this->assertGreaterThanOrEqual(4.5, self::contrast($fg, $bg));
    }

    #[Test]
    public function darkAndLightPaletteMatchesTheChipTokens(): void
    {
        $css = File::get(public_path('brand/portal.css'));
        // the prefers-color-scheme block and the manual [data-theme="dark"] block must carry the same chip colours
        preg_match_all('/--pw-ok-bg: (#[0-9A-F]{6})/', $css, $m);
        $this->assertCount(3, $m[1]);
        $this->assertSame($m[1][1], $m[1][2]);
    }

    // ------------------------------------------------------------------ translations

    /** @return array<string, string> */
    private function flat(array $a, string $prefix = ''): array
    {
        $out = [];
        foreach ($a as $k => $v) {
            is_array($v) ? $out += $this->flat($v, $prefix.$k.'.') : $out[$prefix.$k] = $v;
        }

        return $out;
    }

    #[Test]
    public function everyLocaleHasTheSameKeysAndPlaceholders(): void
    {
        $base = $this->flat(require lang_path('sr/portal_web.php'));
        $this->assertGreaterThan(250, count($base));
        foreach (self::LOCALES as $locale) {
            $rows = $this->flat(require lang_path($locale.'/portal_web.php'));
            $this->assertSame(array_keys($base), array_keys($rows), "$locale keys differ");
            foreach ($base as $key => $text) {
                preg_match_all('/:[a-z]+/', $text, $a);
                preg_match_all('/:[a-z]+/', $rows[$key], $b);
                $this->assertEqualsCanonicalizing($a[0], $b[0], "$locale $key placeholders");
                $this->assertNotSame('', trim($rows[$key]), "$locale $key empty");
            }
        }
    }

    #[Test]
    public function everyKeyUsedByThePortalViewsAndControllersExists(): void
    {
        $base = $this->flat(require lang_path('sr/portal_web.php'));
        $files = collect(File::allFiles(resource_path('views/portal')))->merge(File::allFiles(resource_path('views/components/portal')))->merge(File::allFiles(app_path('Http/Controllers/PortalWeb')));
        $missing = [];
        foreach ($files as $file) {
            preg_match_all("/portal_web\.([a-z_]+(?:\.[a-z_A-Z]+)+|[a-z_]+)(?=['\")\s,])/", File::get($file->getPathname()), $m);
            foreach (array_unique($m[1]) as $key) {
                if (! isset($base[$key]) && ! collect(array_keys($base))->contains(fn ($k) => str_starts_with($k, $key.'.'))) {
                    $missing[] = $key.' ('.$file->getFilename().')';
                }
            }
        }
        $this->assertSame([], $missing, 'translation keys without text');
        // dynamic keys built from variables
        foreach (['withdrawals.meat', 'withdrawals.milk', 'withdrawals.eggs', 'record.subjective', 'record.objective', 'record.assessment', 'record.plan'] as $key) {
            $this->assertArrayHasKey($key, $base);
        }
    }

    #[Test]
    public function serbianLatinIsTheSourceAndTerminIsAlwaysTermin(): void
    {
        foreach (['sr', 'bs', 'hr'] as $locale) {
            $t = require lang_path($locale.'/portal_web.php');
            $this->assertStringContainsStringIgnoringCase('termin', $t['appointments']['book'], $locale);
            $this->assertStringContainsStringIgnoringCase('termin', $t['nav']['appointments'], $locale);
            $this->assertStringNotContainsStringIgnoringCase('sastanak', json_encode($t, JSON_UNESCAPED_UNICODE), $locale);
            $this->assertStringNotContainsStringIgnoringCase('zakazivanje sastanka', json_encode($t, JSON_UNESCAPED_UNICODE));
        }
        $cyr = require lang_path('sr-Cyrl/portal_web.php');
        $this->assertMatchesRegularExpression('/\p{Cyrillic}/u', $cyr['login']['title']);
        $this->assertDoesNotMatchRegularExpression('/[ČčĆćŠšŽžĐđ]/u', json_encode($cyr, JSON_UNESCAPED_UNICODE), 'Cyrillic pack must not leak Latin letters of Serbian');
        $this->assertStringContainsString('JSON', $cyr['data']['export_text']);
        $this->assertStringContainsString('pomoć', mb_strtolower((string) (require lang_path('sr/portal_web.php'))['withdrawals']['note_title']));
        $this->assertStringContainsString('pravni savjet', (require lang_path('sr/portal_web.php'))['withdrawal_note']);
    }
}
