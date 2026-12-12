<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Strict headers for the owner web portal. Pages carry health data, so nothing is cached by the
 * browser or a proxy; the CSP allows only same-origin scripts/styles (the portal ships no inline
 * script or style) and forbids framing. Headers a controller already set (e.g. a download) win.
 */
class PortalWebHeaders
{
    public const CSP = "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; manifest-src 'self'; worker-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = [
            'Content-Security-Policy' => self::CSP,
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex, nofollow',
        ];
        // Static PWA files (manifest, service worker, offline shell) manage their own cache headers.
        if (! $request->routeIs('portal.manifest', 'portal.sw', 'portal.offline')) {
            $headers['Cache-Control'] = 'no-store, private';
        }
        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name) || ($name === 'Cache-Control' && ! str_contains((string) $response->headers->get('Cache-Control'), 'no-store'))) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }
}
