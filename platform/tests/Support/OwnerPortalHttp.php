<?php

namespace Tests\Support;

use App\Models\Owner;
use Illuminate\Support\Facades\Auth;

/**
 * Zajednički HTTP okvir za testove vlasničkog portala: svaki zahtjev ide kao neprivilegovana
 * aplikativna rola pod vlasničkim RLS kontekstom, sa svježim čuvarima (bez keširanog korisnika).
 * Koristi se zajedno sa PortFixtures i UsesRlsRole.
 */
trait OwnerPortalHttp
{
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        Auth::shouldUse('web');
        foreach (['portal', 'sanctum'] as $guard) {
            $instance = $this->app['auth']->guard($guard);
            if (method_exists($instance, 'forgetUser')) {
                $instance->forgetUser();
            }
        }

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    /** @return array<string, string> */
    private function bearer(Owner $owner): array
    {
        $token = $this->asOwner(fn () => $owner->createToken('t', ['portal', 'org:'.$owner->organization_id, 'owner:'.$owner->id]))->plainTextToken;

        return ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'];
    }
}
