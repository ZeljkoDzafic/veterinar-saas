<?php

namespace Tests\Feature;

use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Default UI language is Serbian Latin: no translation key may ever reach the screen. */
class PanelTranslationsTest extends TestCase
{
    private const NAMESPACES = [
        'filament/actions' => 'filament-actions',
        'filament/filament' => 'filament-panels',
        'filament/forms' => 'filament-forms',
        'filament/infolists' => 'filament-infolists',
        'filament/notifications' => 'filament-notifications',
        'filament/support' => 'filament',
        'filament/tables' => 'filament-tables',
        'filament/spatie-laravel-translatable-plugin' => 'filament-spatie-laravel-translatable-plugin',
    ];

    /** @return array<string, array{string}> */
    public static function locales(): array
    {
        return ['sr' => ['sr'], 'bs' => ['bs']];
    }

    /** @return list<string> keys like "filament-panels::pages/auth/login.actions.x" present in the package's English pack */
    private function packageKeys(): array
    {
        $keys = [];
        foreach (self::NAMESPACES as $pkg => $ns) {
            $base = base_path("vendor/{$pkg}/resources/lang/en");
            if (! is_dir($base)) {
                continue;
            }
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS)) as $file) {
                $group = substr($file->getPathname(), strlen($base) + 1, -4);
                foreach (Arr::dot(require $file->getPathname()) as $k => $v) {
                    if ($v === []) {
                        continue;
                    }
                    $keys[] = "{$ns}::{$group}.{$k}";
                }
            }
        }

        foreach (['auth', 'pagination', 'passwords', 'validation'] as $group) {
            foreach (Arr::dot(require base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/en/{$group}.php")) as $k => $v) {
                if ($v === []) {
                    continue;
                }
                $keys[] = "{$group}.{$k}";
            }
        }

        return $keys;
    }

    #[Test]
    #[DataProvider('locales')]
    public function everyFilamentAndLaravelKeyIsTranslated(string $locale): void
    {
        $this->assertNotEmpty($keys = $this->packageKeys());
        $missing = array_values(array_filter($keys, fn ($k) => ! app('translator')->hasForLocale($k, $locale)));

        $this->assertSame([], array_slice($missing, 0, 20), count($missing)." untranslated keys in {$locale}");
    }

    #[Test]
    public function defaultLocalePagesShowNoRawKeys(): void
    {
        foreach (['/practice/login', '/platform/login', '/practice/password-reset/request'] as $url) {
            $html = $this->get($url);
            if ($html->status() === 404) {
                continue;
            }
            $this->assertDoesNotMatchRegularExpression('/filament-[a-z-]+::[a-z\/_-]+\.[a-z_.]+/', $html->getContent(), $url);
        }
    }

    #[Test]
    public function forgotPasswordLinkIsReadable(): void
    {
        $this->assertSame('Zaboravili ste šifru?', trans('filament-panels::pages/auth/login.actions.request_password_reset.label', [], 'sr'));
        $this->assertSame('Zaboravili ste šifru?', trans('filament-panels::pages/auth/login.actions.request_password_reset.label', [], 'bs'));
        $this->get('/practice/login')->assertOk()->assertSee('Zaboravili ste šifru?');
    }
}
