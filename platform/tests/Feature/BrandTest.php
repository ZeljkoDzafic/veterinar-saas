<?php

namespace Tests\Feature;

use App\Support\Brand\Brand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BrandTest extends TestCase
{
    /** WCAG relative luminance contrast ratio. */
    private static function contrast(string $a, string $b): float
    {
        $lum = function (string $hex): float {
            $hex = ltrim($hex, '#');
            $c = array_map(fn ($v) => hexdec($v) / 255, str_split($hex, 2));
            $c = array_map(fn ($v) => $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4, $c);

            return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
        };
        [$l1, $l2] = [$lum($a), $lum($b)];

        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    }

    /** @return array<string, array{string, string}> */
    public static function textPairs(): array
    {
        $p = Brand::PALETTE;

        return [
            'ink on cream' => [$p['ink'], $p['cream']],
            'forest on cream' => [$p['forest'], $p['cream']],
            'forest on sand' => [$p['forest'], $p['sand']],
            'white on orange button' => ['#FFFFFF', $p['orange']],
            'white on forest button' => ['#FFFFFF', $p['forest']],
            'sand on forest (icon, wordmark)' => [$p['sand'], $p['forest']],
            'sand on deep (dark mode)' => [$p['sand'], $p['forest_deep']],
        ];
    }

    #[Test]
    #[DataProvider('textPairs')]
    public function textPairsMeetWcagAa(string $fg, string $bg): void
    {
        $this->assertGreaterThanOrEqual(4.5, self::contrast($fg, $bg));
    }

    #[Test]
    public function landingPageIsBrandedServedInSerbianLatinAndHasNoCyrillic(): void
    {
        $html = $this->withHeaders(['Accept-Language' => 'sr'])->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('<title>Moj Veterinar</title>', $html);
        $this->assertStringContainsString('lang="sr"', $html);
        $this->assertStringContainsString('manifest.webmanifest', $html);
        $this->assertDoesNotMatchRegularExpression('/\p{Cyrillic}/u', $html);
    }

    #[Test]
    public function pwaManifestIsValidAndBranded(): void
    {
        $manifest = json_decode((string) file_get_contents(public_path('brand/manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('Moj Veterinar', $manifest['name']);
        $this->assertSame('sr', $manifest['lang']);
        $this->assertSame(Brand::PALETTE['forest'], $manifest['theme_color']);
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
    }

    #[Test]
    public function panelsUseTheBrand(): void
    {
        foreach (['practice', 'platform'] as $id) {
            $this->assertStringContainsString('Moj Veterinar', filament()->getPanel($id)->getBrandName());
        }
        $this->get('/practice/login')->assertOk()->assertSee('brand/manifest.webmanifest', false);
    }

    #[Test]
    public function mailFromNameIsTheBrand(): void
    {
        $this->assertSame('Moj Veterinar', config('mail.from.name'));
    }
}
