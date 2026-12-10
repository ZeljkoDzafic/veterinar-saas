<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use App\Support\Privacy\OrganizationRunner;
use App\Support\Tenancy\TenantScope;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autentikacija API ključem ambulante: `Authorization: Bearer mvk.<ambulanta>.<id>.<tajna>` (ili
 * `X-Api-Key`). Parametar je potrebna dozvola: `AuthenticateApiKey::class.':appointments:read'`.
 *
 * Ne koristi TenantContext, `X-Organization-ID` ni sesiju: ambulanta dolazi ISKLJUČIVO iz ključa,
 * a tajnu potvrđuje `hash_equals`. Zahtjev se izvršava u kontekstu te ambulante (RLS GUC kroz
 * `OrganizationRunner`), pa ne zavisi od sigurnosne grane. Svaki neuspjeh je ISTI 401 (nepostojeći,
 * istekao, opozvan, pogrešna tajna): nema enumeracije. Pogrešna dozvola je 403. Rate limit je po
 * ključu (`rate_limit_per_minute`), uz IP throttle na ruti.
 */
final class AuthenticateApiKey
{
    public function __construct(private readonly OrganizationRunner $runner) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next, string $scope): Response
    {
        $raw = $request->bearerToken() ?? $request->header('X-Api-Key');

        if (! is_string($raw) || preg_match('/^mvk\.(\d{1,18})\.(\d{1,18})\.([A-Za-z0-9]{48})$/', $raw, $m) !== 1) {
            return $this->unauthorized();
        }

        [, $organizationId, $keyId, $secret] = $m;

        return $this->runner->run((int) $organizationId, function () use ($organizationId, $keyId, $secret, $scope, $request, $next): Response {
            $key = ApiKey::query()->withoutGlobalScope(TenantScope::class)
                ->where('organization_id', (int) $organizationId)->find((int) $keyId);

            if (! $key instanceof ApiKey || ! hash_equals($key->key_hash, hash('sha256', $secret)) || ! $key->isActive()) {
                return $this->unauthorized();
            }

            if (! $key->hasScope($scope)) {
                return response()->json(['message' => 'Forbidden'], 403);
            }

            $limiterKey = 'api-key:'.$key->id;

            if (RateLimiter::tooManyAttempts($limiterKey, $key->rate_limit_per_minute)) {
                return response()->json(['message' => 'Too Many Requests'], 429, ['Retry-After' => (string) RateLimiter::availableIn($limiterKey)]);
            }

            RateLimiter::hit($limiterKey, 60);

            // Upis zadnje upotrebe najviše jednom u minuti (ne opterećuje svaki zahtjev).
            if ($key->last_used_at === null || $key->last_used_at->lessThan(now()->subMinute())) {
                $key->forceFill(['last_used_at' => now()])->save();
            }

            $request->attributes->set('api_key_organization_id', $key->organization_id);

            return $next($request);
        });
    }

    private function unauthorized(): Response
    {
        return response()->json(['message' => 'Unauthenticated'], 401, ['WWW-Authenticate' => 'Bearer']);
    }
}
