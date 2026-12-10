<?php

namespace Tests\Feature;

use App\Http\Middleware\SetUiLocale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UiLocaleTest extends TestCase
{
    /** @return array<string, array{?string, string}> */
    public static function headers(): array
    {
        // Odluka vlasnika proizvoda 2026-12-10: jezik preglednika se ne gleda, svi dobijaju srpski latinicu.
        return [
            'none defaults to Serbian Latin' => [null, 'sr'],
            'plain sr stays Latin' => ['sr', 'sr'],
            'sr-Latn stays Latin' => ['sr-Latn-RS', 'sr'],
            'cyrillic browser still Latin' => ['sr-Cyrl', 'sr'],
            'bosnian browser still Serbian' => ['bs-BA,bs;q=0.9,en;q=0.5', 'sr'],
            'english browser still Serbian' => ['en-US,en;q=0.9', 'sr'],
            'croatian browser still Serbian' => ['en;q=0.4,hr;q=0.9', 'sr'],
        ];
    }

    #[Test]
    #[DataProvider('headers')]
    public function browserLanguageNeverChangesTheDefault(?string $header, string $expected): void
    {
        $response = $this->withHeaders(['Accept-Language' => $header ?? ''])
            ->getJson('/api/public/emergency-numbers');

        $response->assertHeader('Content-Language', $expected);
    }

    #[Test]
    public function defaultConfigIsSerbianLatin(): void
    {
        $this->assertSame('sr', config('app.locale'));
        $this->assertSame('sr', config('app.fallback_locale'));
    }

    #[Test]
    public function serbianNeverResolvesToCyrillicImplicitly(): void
    {
        $this->assertSame('sr', SetUiLocale::normalize('sr'));
        $this->assertSame('sr', SetUiLocale::normalize('sr_RS'));
        $this->assertSame('sr-Cyrl', SetUiLocale::normalize('sr_Cyrl'));
    }

    #[Test]
    public function queryParameterOverridesHeader(): void
    {
        $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/public/emergency-numbers?lang=sr-Cyrl')
            ->assertHeader('Content-Language', 'sr-Cyrl');
    }

    #[Test]
    public function latinStringsAreServedForSr(): void
    {
        app()->setLocale('sr');
        $this->assertSame('Moj Veterinar', __('app.name'));
        $this->assertDoesNotMatchRegularExpression('/\p{Cyrillic}/u', __('app.tagline'));
    }
}
