<?php

declare(strict_types=1);

namespace App\Domain\Billing\Plans;

/**
 * Čitač `config/plans.php` (D-01, ADR-0020): definicije planova bez baze i bez cijena. Nepoznat kôd pada na
 * `plans.fallback`; ambulanta bez koda dobija `plans.default`.
 */
final class PlanCatalog
{
    /** @return array<string, array<string, mixed>> */
    public function all(): array
    {
        /** @var array<string, array<string, mixed>> $plans */
        $plans = (array) config('plans.plans', []);

        return $plans;
    }

    /** @return array<string, string> kôd => naziv, za Filament Select */
    public function options(): array
    {
        $options = [];
        foreach ($this->all() as $code => $plan) {
            $options[$code] = (string) ($plan['label'] ?? $code);
        }

        return $options;
    }

    public function exists(string $code): bool
    {
        return array_key_exists($code, $this->all());
    }

    public function defaultCode(): string
    {
        return $this->resolveExisting((string) config('plans.default', 'pilot'));
    }

    public function fallbackCode(): string
    {
        return $this->resolveExisting((string) config('plans.fallback', 'basic'));
    }

    /** Kôd plana koji se stvarno primjenjuje za dodijeljeni kôd (null = zadani, nepoznat = fallback). */
    public function resolveCode(?string $code): string
    {
        if ($code === null || $code === '') {
            return $this->defaultCode();
        }

        return $this->exists($code) ? $code : $this->fallbackCode();
    }

    /** @return array<string, mixed> */
    public function plan(?string $code): array
    {
        return $this->all()[$this->resolveCode($code)] ?? ['limits' => [], 'entitlements' => []];
    }

    public function label(?string $code): string
    {
        $resolved = $this->resolveCode($code);

        return (string) ($this->plan($code)['label'] ?? $resolved);
    }

    public function isExample(?string $code): bool
    {
        return (bool) ($this->plan($code)['example'] ?? false);
    }

    public function requiresSubscription(?string $code): bool
    {
        return (bool) ($this->plan($code)['requires_subscription'] ?? true);
    }

    /** null = neograničeno (ili limit nije definisan za plan). */
    public function limit(?string $code, string $key): ?int
    {
        $limits = (array) ($this->plan($code)['limits'] ?? []);
        $value = $limits[$key] ?? null;

        return is_numeric($value) ? (int) $value : null;
    }

    public function includes(?string $code, string $feature): bool
    {
        $entitlements = (array) ($this->plan($code)['entitlements'] ?? []);

        return (bool) ($entitlements[$feature] ?? false);
    }

    /** @return list<string> */
    public function limitKeys(): array
    {
        $keys = [];
        foreach ($this->all() as $plan) {
            foreach (array_keys((array) ($plan['limits'] ?? [])) as $key) {
                $keys[] = (string) $key;
            }
        }

        return array_values(array_unique($keys));
    }

    /** @return list<string> */
    public function featureKeys(): array
    {
        $keys = [];
        foreach ($this->all() as $plan) {
            foreach (array_keys((array) ($plan['entitlements'] ?? [])) as $key) {
                $keys[] = (string) $key;
            }
        }

        return array_values(array_unique($keys));
    }

    public function graceDays(): int
    {
        return max(0, (int) config('plans.grace_days', 0));
    }

    private function resolveExisting(string $code): string
    {
        if ($this->exists($code)) {
            return $code;
        }

        $all = array_keys($this->all());

        return (string) ($all[0] ?? $code);
    }
}
