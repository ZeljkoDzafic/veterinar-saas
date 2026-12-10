<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A-12 (AUDIT N6, AGENTS rule 6): a visitor's position must never travel in a URL, because query
 * strings end up in reverse proxy / access logs, browser history and Referer headers. Public
 * endpoints that need coordinates take them in a POST body; a request that puts them in the query
 * string is refused before any controller (and before any logging of its parameters) runs.
 */
class RejectCoordinatesInQuery
{
    /** @var list<string> */
    public const KEYS = ['lat', 'lng', 'lon', 'latitude', 'longitude'];

    public function handle(Request $request, Closure $next): Response
    {
        foreach (self::KEYS as $key) {
            if ($request->query->has($key)) {
                return response()->json([
                    'message' => 'Koordinate se ne šalju u URL-u. Koristite POST sa JSON tijelom.',
                ], 422);
            }
        }

        return $next($request);
    }
}
