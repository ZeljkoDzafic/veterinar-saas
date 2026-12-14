<?php

declare(strict_types=1);

namespace App\Support\Pricing;

/**
 * Prikazni model javnog cjenovnika. Cijene dolaze isključivo iz `config/pricing.php`, a limiti i funkcije planova iz
 * `config/plans.php` (ništa se ne ponavlja). Cijena `null` (ili iznos označen `proposed` dok
 * `pricing.publish_proposed` nije uključena) znači "Cijena na upit": broj se nikad ne prikazuje.
 *
 * @phpstan-type PlanView array{key: string, plan_code: string, featured: bool, example: bool, prices: array<string, int|null>, has_price: bool, extra_location: array<string, int|null>, trial_days: int|null, limits: list<array{key: string, value: int|null}>, features: list<string>}
 */
final class PricingCatalog
{
    /** @return list<PlanView> */
    public function plans(): array
    {
        $recommended = config('pricing.recommended');
        $out = [];

        foreach ((array) config('pricing.plans', []) as $key => $plan) {
            $code = (string) ($plan['plan_code'] ?? $key);
            $visible = ! ($plan['proposed'] ?? false) || (bool) config('pricing.publish_proposed', false);
            $prices = [];
            $extra = [];
            foreach (array_keys((array) config('pricing.currencies', [])) as $currency) {
                $prices[$currency] = $visible ? $this->amount($plan['price'][$currency] ?? null) : null;
                $extra[$currency] = $visible ? $this->amount($plan['extra_location'][$currency] ?? null) : null;
            }

            $out[] = [
                'key' => (string) $key,
                'plan_code' => $code,
                'featured' => $recommended !== null && $recommended === (string) $key,
                'example' => (bool) config("plans.plans.{$code}.example", false),
                'prices' => $prices,
                'has_price' => array_filter($prices, fn ($p) => $p !== null) !== [],
                'extra_location' => $extra,
                'trial_days' => isset($plan['trial_days']) ? (int) $plan['trial_days'] : null,
                'limits' => $this->limits($code),
                'features' => $this->features($code),
            ];
        }

        return $out;
    }

    public function hasAnyPrice(): bool
    {
        return array_filter($this->plans(), fn (array $p) => $p['has_price']) !== [];
    }

    /** Zadana valuta za jezik stranice. */
    public function currency(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $code = (string) config("pricing.default_currency.{$locale}", 'BAM');

        return array_key_exists($code, (array) config('pricing.currencies', [])) ? $code : (string) array_key_first((array) config('pricing.currencies', ['BAM' => []]));
    }

    public function money(string $currency, int $amount): string
    {
        $label = (string) config("pricing.currencies.{$currency}.label", $currency);

        return number_format($amount, 0, ',', '.').' '.$label;
    }

    /** Schema.org Offer redovi: samo za planove sa postavljenom cijenom. @return list<array<string, mixed>> */
    public function offers(string $currency): array
    {
        $offers = [];
        foreach ($this->plans() as $plan) {
            $price = $plan['prices'][$currency] ?? null;
            if ($price === null) {
                continue;
            }
            $offers[] = [
                '@type' => 'Offer',
                'name' => $this->planName($plan['plan_code']),
                'price' => (string) $price,
                'priceCurrency' => $currency,
                'priceSpecification' => ['@type' => 'UnitPriceSpecification', 'price' => (string) $price, 'priceCurrency' => $currency, 'unitText' => (string) config('pricing.period', 'month')],
            ];
        }

        return $offers;
    }

    public function planName(string $planCode): string
    {
        $name = __('plans.names.'.$planCode);

        return $name === 'plans.names.'.$planCode ? $planCode : (string) preg_replace('/\s*\(primjer\)$/u', '', $name);
    }

    /** @return list<array{key: string, value: int|null}> */
    private function limits(string $code): array
    {
        $limits = (array) config("plans.plans.{$code}.limits", []);
        $rows = [];
        foreach ((array) config('pricing.show_limits', []) as $key) {
            if (! array_key_exists($key, $limits)) {
                continue;
            }
            $value = $limits[$key] === null ? null : (int) $limits[$key];
            if ($value === 0) {
                continue;
            }
            $rows[] = ['key' => (string) $key, 'value' => $value];
        }

        return $rows;
    }

    /** @return list<string> */
    private function features(string $code): array
    {
        $entitlements = (array) config("plans.plans.{$code}.entitlements", []);

        return array_values(array_filter((array) config('pricing.show_entitlements', []), fn ($key) => ($entitlements[$key] ?? false) === true));
    }

    private function amount(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }
}
