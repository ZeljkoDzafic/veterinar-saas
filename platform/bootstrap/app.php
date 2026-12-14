<?php

use App\Http\Middleware\EnsureOrganizationAccess;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsurePortalOwner;
use App\Http\Middleware\EnsureTenantContext;
use App\Http\Middleware\EnsureTokenOrganization;
use App\Http\Middleware\EnsureWebPortalOwner;
use App\Http\Middleware\PortalWebHeaders;
use App\Http\Middleware\RejectCoordinatesInQuery;
use App\Http\Middleware\RequireStaffMfa;
use App\Http\Middleware\ResolvePublicTenant;
use App\Http\Middleware\RunsInSystemContext;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetUiLocale;
use App\Http\Middleware\VideoEmbedCsp;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [SetUiLocale::class, SecurityHeaders::class, VideoEmbedCsp::class]);
        $middleware->api(append: [SetUiLocale::class, SecurityHeaders::class]);
        $middleware->redirectGuestsTo(fn () => url('/practice/login'));
        $middleware->alias([
            'tenant' => EnsureTenantContext::class,
            'tenant.access' => EnsureOrganizationAccess::class,
            'platform.admin' => EnsurePlatformAdmin::class,
            'mfa' => RequireStaffMfa::class,
            'public.system' => RunsInSystemContext::class,
            'public.tenant' => ResolvePublicTenant::class,
            'token.org' => EnsureTokenOrganization::class,
            'portal.owner' => EnsurePortalOwner::class,
            'portal.web' => EnsureWebPortalOwner::class,
            'portal.headers' => PortalWebHeaders::class,
            'no.query.coordinates' => RejectCoordinatesInQuery::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
