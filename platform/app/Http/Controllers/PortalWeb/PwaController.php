<?php

namespace App\Http\Controllers\PortalWeb;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * PWA files of the owner portal (spec 007, ADR-0018): one app for pet owners and farmers,
 * personalised by the owner's data after login. Manifest, service worker and offline shell contain
 * no personal data and are served without a session.
 */
class PwaController extends Controller
{
    public const SCOPE = '/moj-portal/';

    public function manifest(): JsonResponse
    {
        $t = fn (string $key): string => __('portal_web.'.$key);

        return response()->json([
            'id' => self::SCOPE,
            'name' => 'Moj Veterinar',
            'short_name' => 'Moj Veterinar',
            'description' => $t('pwa.description'),
            'lang' => str_replace('_', '-', app()->getLocale()),
            'dir' => 'ltr',
            'start_url' => self::SCOPE.'?source=pwa',
            'scope' => self::SCOPE,
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#FBF7F0',
            'theme_color' => '#1F4D3A',
            'categories' => ['health', 'lifestyle'],
            'icons' => [
                ['src' => '/brand/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/brand/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/brand/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
                ['src' => '/brand/icon.svg', 'sizes' => 'any', 'type' => 'image/svg+xml', 'purpose' => 'any'],
            ],
            'shortcuts' => [
                ['name' => $t('nav.pets'), 'url' => self::SCOPE.'ljubimci?source=shortcut', 'icons' => [['src' => '/brand/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png']]],
                ['name' => $t('nav.farms'), 'url' => self::SCOPE.'gazdinstva?source=shortcut', 'icons' => [['src' => '/brand/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png']]],
                ['name' => $t('nav.appointments'), 'url' => self::SCOPE.'termini?source=shortcut', 'icons' => [['src' => '/brand/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png']]],
                ['name' => $t('nav.withdrawals'), 'url' => self::SCOPE.'karence?source=shortcut', 'icons' => [['src' => '/brand/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png']]],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'public, max-age=3600'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function serviceWorker(): Response
    {
        $assets = ['brand/brand.css', 'brand/portal.css', 'brand/portal.js', 'brand/fonts/figtree-latin.woff2', 'brand/fonts/nunito-latin.woff2'];
        $version = substr(md5(implode('|', array_map(fn (string $a) => (string) @filemtime(public_path($a)), $assets)).'|v1'), 0, 12);
        $source = (string) file_get_contents(resource_path('pwa/sw.js'));
        $body = str_replace(['__VERSION__', '__SCOPE__'], [$version, self::SCOPE], $source);

        return response($body, 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Service-Worker-Allowed' => self::SCOPE,
            'Cache-Control' => 'no-cache',
        ]);
    }

    /** Static offline shell: no session, no personal data, cached by the service worker at install. */
    public function offline(): View
    {
        return view('portal.offline');
    }
}
