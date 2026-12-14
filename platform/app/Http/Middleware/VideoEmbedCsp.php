<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds `frame-src https://www.youtube-nocookie.com` only to responses whose page rendered an
 * <x-video-embed> with a valid video ID (the component sets the request attribute). Pages without a
 * video get no Content-Security-Policy from this middleware. An existing policy is extended, never
 * replaced, and only when it has no frame-src of its own.
 */
class VideoEmbedCsp
{
    public const ATTRIBUTE = 'video_embed_used';

    public const FRAME_SRC = 'frame-src https://www.youtube-nocookie.com';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->attributes->get(self::ATTRIBUTE) !== true) {
            return $response;
        }

        $existing = $response->headers->get('Content-Security-Policy');
        if ($existing === null || trim($existing) === '') {
            $response->headers->set('Content-Security-Policy', self::FRAME_SRC);
        } elseif (! str_contains($existing, 'frame-src')) {
            $response->headers->set('Content-Security-Policy', rtrim($existing, "; \t").'; '.self::FRAME_SRC);
        }

        return $response;
    }
}
