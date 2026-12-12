<?php

namespace Tests\Feature\Messaging;

use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Spec 008: the message texts exist in every UI language and stay neutral (no clinical content). */
class MessagingTextsTest extends TestCase
{
    private const LOCALES = ['sr', 'bs', 'hr', 'en', 'sr-Cyrl'];

    /** Words that must never appear in a login code, link or reminder text. */
    private const FORBIDDEN = ['dijagnoz', 'bolest', 'terapij', 'vakcin', 'cijepl', 'operacij', 'diagnos', 'surgery', 'disease', 'дијагноз', 'болест', 'вакцин'];

    /** @return array<string, array{string}> */
    public static function locales(): array
    {
        return array_combine(self::LOCALES, array_map(fn ($l) => [$l], self::LOCALES));
    }

    #[Test]
    #[DataProvider('locales')]
    public function everyLocaleHasTheSameKeysAsTheDefault(string $locale): void
    {
        $default = array_keys(Arr::dot(require lang_path('sr/messaging.php')));
        $other = array_keys(Arr::dot(require lang_path($locale.'/messaging.php')));

        $this->assertSame($default, $other);
    }

    #[Test]
    #[DataProvider('locales')]
    public function codeAndChatTextsAreNeutral(string $locale): void
    {
        $texts = [
            __('messaging.otp.text', ['code' => '123456'], $locale),
            __('messaging.otp.subject', [], $locale),
            __('messaging.chat.linked', [], $locale),
            __('messaging.chat.stopped', [], $locale),
            __('messaging.chat.invalid', [], $locale),
            __('reminders.sms', ['animal' => 'X', 'practice' => 'Y', 'when' => 'Z'], $locale),
        ];

        foreach ($texts as $text) {
            $this->assertNotSame('', $text);
            $this->assertStringNotContainsString('messaging.', $text, 'missing translation');
            foreach (self::FORBIDDEN as $word) {
                $this->assertStringNotContainsStringIgnoringCase($word, $text);
            }
        }
        $this->assertStringContainsString('123456', __('messaging.otp.text', ['code' => '123456'], $locale));
        $this->assertStringContainsString('STOP', __('messaging.chat.linked', [], $locale));
    }
}
