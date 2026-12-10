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
        return [
            'none defaults to Serbian Latin' => [null, 'sr'],
            'plain sr stays Latin' => ['sr', 'sr'],
            'sr-RS stays Latin' => ['sr-RS,sr;q=0.9', 'sr'],
            'sr-Latn stays Latin' => ['sr-Latn-RS', 'sr'],
            'explicit sr-Cyrl' => ['sr-Cyrl', 'sr-Cyrl'],
            'bosnian' => ['bs-BA,bs;q=0.9,en;q=0.5', 'bs'],
            'unsupported falls back' => ['de-DE,fr;q=0.8', 'sr'],
            'quality ordering' => ['en;q=0.4,hr;q=0.9', 'hr'],
        ];
    }

    #[Test]
    #[DataProvider('headers')]
    public function acceptLanguageIsResolved(?string $header, string $expected): void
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
