<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Staff must pass a second factor once per session (A-04). Mandatory when
 * config('auth.staff_mfa.required') is on (production default). Applied to both Filament panels
 * and staff web routes; the challenge routes themselves are exempt.
 */
class RequireStaffMfa
{
    public const SESSION_KEY = 'mfa_verified_user_id';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! config('auth.staff_mfa.required') || $user === null || $request->routeIs('mfa.*', 'filament.*.auth.logout')) {
            return $next($request);
        }

        if ((string) $request->session()->get(self::SESSION_KEY) === (string) $user->getAuthIdentifier()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, 'Multi-factor authentication required.');
        }

        $request->session()->put('mfa_intended', $request->fullUrl());

        return redirect()->route('mfa.challenge');
    }
}
