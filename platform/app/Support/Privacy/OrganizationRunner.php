<?php

namespace App\Support\Privacy;

use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Izvršava kod u kontekstu JEDNE ambulante za poslove bez HTTP middleware-a (komande, javni
 * tokovi bez prijave, API ključ). Postavlja postojeći RLS GUC `app.current_organization_id`
 * (set_config sa is_local = true unutar transakcije) i vraća prethodnu vrijednost, pa kontekst
 * ne curi ni u sljedeći poziv ni u test koji je omotan transakcijom.
 *
 * Ne dira TenantContext ni middleware; kad sigurnosna grana (feature/security-p0) uvede vlastiti
 * mehanizam za sistemske poslove, zamjena je na JEDNOM mjestu (ova klasa).
 *
 * `organizationIds()` čita listu ambulanti. `organizations` je pod RLS-om (vidi samo tekuću),
 * pa se lista čita preko privilegovane konekcije za migracije kad je podešena
 * (DB_MIGRATION_CONNECTION). Čita se samo `id`; svaka dalja radnja ide kroz `run()`.
 */
class OrganizationRunner
{
    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function run(int $organizationId, Closure $callback, ?int $userId = null): mixed
    {
        return DB::transaction(function () use ($organizationId, $callback, $userId) {
            $previousOrg = $this->current('app.current_organization_id');
            $previousUser = $this->current('app.current_user_id');

            $this->set('app.current_organization_id', (string) $organizationId);
            if ($userId !== null) {
                $this->set('app.current_user_id', (string) $userId);
            }

            try {
                return $callback();
            } finally {
                $this->set('app.current_organization_id', $previousOrg);
                $this->set('app.current_user_id', $previousUser);
            }
        });
    }

    /** @return list<int> */
    public function organizationIds(): array
    {
        $connection = config('database.migration_connection') ?: config('database.default');

        return DB::connection(is_string($connection) ? $connection : null)
            ->table('organizations')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /** Postoji li aktivna ambulanta (čita privilegovana konekcija, jer `organizations` vidi samo tekuću). */
    public function organizationIsActive(int $organizationId): bool
    {
        $connection = config('database.migration_connection') ?: config('database.default');

        return DB::connection(is_string($connection) ? $connection : null)
            ->table('organizations')
            ->where('id', $organizationId)
            ->where('status', 'active')
            ->exists();
    }

    private function current(string $name): string
    {
        $row = DB::selectOne('select current_setting(?, true) as value', [$name]);

        return (string) ($row->value ?? '');
    }

    private function set(string $name, string $value): void
    {
        DB::select('select set_config(?, ?, true)', [$name, $value]);
    }
}
