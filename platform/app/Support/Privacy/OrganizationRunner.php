<?php

namespace App\Support\Privacy;

use App\Support\Tenancy\SystemContext;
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
 * `organizationIds()` čita listu ambulanti kroz SystemContext (sistemska rola, samo `id`); svaka
 * dalja radnja ide kroz `run()`. Ranije je ovo išlo preko DB_MIGRATION_CONNECTION (vlasnička
 * konekcija); sada aplikacija ne treba vlasnički pristup u runtime-u.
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

    /**
     * Ids of all organizations. `organizations` is under RLS (a tenant sees only its own), so the
     * list is read with the reviewed system scope (SystemContext, PORT-0001 / PD-09). Only `id`.
     *
     * @return list<int>
     */
    public function organizationIds(): array
    {
        return SystemContext::run(fn () => DB::table('organizations')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all());
    }

    /** Postoji li aktivna ambulanta (system scope: `organizations` tenant vidi samo svoju). */
    public function organizationIsActive(int $organizationId): bool
    {
        return SystemContext::run(fn () => DB::table('organizations')
            ->where('id', $organizationId)
            ->where('status', 'active')
            ->exists());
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
