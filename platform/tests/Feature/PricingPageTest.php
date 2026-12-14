<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Platform\Widgets\PricingOverviewWidget;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\TenderFixtures;
use Tests\TestCase;

final class PricingPageTest extends TestCase
{
    use TenderFixtures;

    private const LOCALES = ['sr', 'bs', 'hr', 'en', 'sr-Cyrl'];

    /** Prices are set in config/pricing.php (CIJENE-TRZISTE-2026-12.md); tests of the "not set" paths clear them first. */
    private function clearPrices(): void
    {
        foreach (['basic', 'standard', 'group'] as $plan) {
            config(["pricing.plans.{$plan}.price" => ['BAM' => null, 'EUR' => null]]);
        }
    }

    /** @return array<string, array{string}> */
    public static function locales(): array
    {
        return array_combine(self::LOCALES, array_map(fn ($l) => [$l], self::LOCALES));
    }

    #[Test]
    #[DataProvider('locales')]
    public function pageRendersInEveryLocaleWithSeoMeta(string $locale): void
    {
        $r = $this->get('/cijene?lang='.$locale)->assertOk();
        $html = (string) $r->getContent();

        $r->assertHeader('Content-Language', $locale);
        $this->assertStringContainsString(__('pricing.meta_title', [], $locale), html_entity_decode($html));
        $this->assertStringContainsString('rel="canonical" href="'.route('pricing').'"', $html);
        $this->assertStringContainsString('property="og:title"', $html);
        $this->assertStringContainsString('name="description"', $html);
        $this->assertDoesNotMatchRegularExpression('/(?<![\/\w])pricing\.[a-z_]+/', $html, 'missing translation key');
        $this->assertStringContainsString(__('pricing.tax_note', [], $locale), html_entity_decode($html));
    }

    #[Test]
    public function nullPriceShowsOnRequestAndNoNumberOrOffer(): void
    {
        $this->clearPrices();
        $html = (string) $this->get('/cijene')->assertOk()->getContent();

        $this->assertStringContainsString('Cijena na upit', $html);
        $this->assertStringContainsString('data-on-request', $html);
        $this->assertStringNotContainsString('pr-amount', $html);
        $this->assertStringNotContainsString('"@type":"Offer"', $html);
        $this->assertStringContainsString('data-testid="pricing-pending"', $html);
        foreach (['basic', 'standard', 'group'] as $plan) {
            $this->assertStringContainsString('data-plan="'.$plan.'"', $html);
        }
    }

    #[Test]
    public function configuredPriceIsShownFromConfigWithOfferAndOthersStayOnRequest(): void
    {
        $this->clearPrices();
        config(['pricing.plans.standard.price' => ['BAM' => 49, 'EUR' => 25], 'pricing.recommended' => 'standard']);

        $html = (string) $this->get('/cijene')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/data-plan="standard".*?pr-amount">49</s', $html);
        $this->assertStringContainsString('25 €', $html);
        $this->assertStringContainsString('"@type":"Offer"', $html);
        $this->assertSame(1, substr_count($html, '"@type":"Offer"'));
        $this->assertSame(2, substr_count($html, 'data-on-request'), 'basic and group stay on request');
        $this->assertStringNotContainsString('data-testid="pricing-pending"', $html);
        $this->assertStringContainsString('Preporučeno', $html);
    }

    #[Test]
    public function proposedPriceIsHiddenUnlessPublishFlagIsOn(): void
    {
        $this->clearPrices();
        config(['pricing.plans.basic.price' => ['BAM' => 29, 'EUR' => 15], 'pricing.plans.basic.proposed' => true]);

        $hidden = (string) $this->get('/cijene')->getContent();
        $this->assertStringNotContainsString('pr-amount', $hidden);

        config(['pricing.publish_proposed' => true]);
        $this->assertStringContainsString('pr-amount">29<', (string) $this->get('/cijene')->getContent());
    }

    #[Test]
    public function recommendedPricesFromMarketResearchAreLiveWithOneOfferPerPlan(): void
    {
        $html = (string) $this->get('/cijene')->assertOk()->getContent();

        foreach (['basic' => 39, 'standard' => 79, 'group' => 179] as $plan => $km) {
            $this->assertMatchesRegularExpression('/data-plan="'.$plan.'".*?pr-amount">'.$km.'</s', $html);
            $this->assertSame($km, config("pricing.plans.{$plan}.price.BAM"));
        }
        $this->assertSame([20, 40, 92], [config('pricing.plans.basic.price.EUR'), config('pricing.plans.standard.price.EUR'), config('pricing.plans.group.price.EUR')]);
        $this->assertSame(3, substr_count($html, '"@type":"Offer"'));
        $this->assertStringNotContainsString('data-on-request', $html);
        $this->assertStringNotContainsString('data-testid="pricing-pending"', $html);
    }

    #[Test]
    public function limitsAreReadFromPlansConfigAndNeverDuplicated(): void
    {
        config(['plans.plans.basic.limits.users' => 7]);

        $this->assertStringContainsString('Korisnici: 7', (string) $this->get('/cijene')->getContent());

        foreach ((array) config('pricing.plans') as $plan) {
            $this->assertSame(['plan_code', 'price', 'extra_location', 'trial_days', 'proposed'], array_keys($plan), 'pricing.php must not carry limits or features');
        }
        foreach ((array) config('plans.plans') as $code => $plan) {
            $this->assertNull($plan['price'], "plans.php must not carry a price ({$code})");
        }
    }

    #[Test]
    public function limitWordingStaysNeutralWhileEnforcementIsOff(): void
    {
        config(['plans.enabled' => false]);
        $html = (string) $this->get('/cijene')->getContent();

        $this->assertStringContainsString('Uključeno u plan', $html);
        $this->assertStringNotContainsStringIgnoringCase('ograničen', str_replace('bez ograničenja', '', $html));
    }

    #[Test]
    public function navigationAndSitemapLinkToPricing(): void
    {
        $home = (string) $this->get('/')->getContent();
        $this->assertGreaterThanOrEqual(2, substr_count($home, 'href="'.route('pricing').'"'), 'header and footer link');

        $sitemap = (string) $this->get('/imenik/sitemap.xml')->getContent();
        $this->assertStringContainsString('<loc>'.route('pricing').'</loc>', $sitemap);
    }

    #[Test]
    public function everyLocaleHasTheSameKeysAndNoLocaleUsesCas(): void
    {
        $keys = fn (string $l) => array_keys(Arr::dot(trans('pricing', [], $l)));
        $base = $keys('sr');
        foreach (self::LOCALES as $locale) {
            $this->assertSame($base, $keys($locale), "keys differ in {$locale}");
        }
        $this->assertStringNotContainsStringIgnoringCase(' čas', (string) file_get_contents(lang_path('sr/pricing.php')));
    }

    #[Test]
    public function adminWidgetListsPlansWithConfigPricesAndOrganizationCounts(): void
    {
        $a = $this->makeOrg('Plan A');
        $a->forceFill(['plan_code' => 'standard'])->save();
        $b = $this->makeOrg('Plan B');
        $b->forceFill(['plan_code' => 'standard'])->save();
        $this->clearPrices();
        config(['pricing.plans.standard.price' => ['BAM' => 49, 'EUR' => null]]);

        $rows = collect((new PricingOverviewWidget)->getData()['rows'])->keyBy('plan_code');

        $this->assertSame(2, $rows['standard']['organizations']);
        $this->assertSame('49 KM', $rows['standard']['prices']['BAM']);
        $this->assertNull($rows['basic']['prices']['BAM']);
    }
}
