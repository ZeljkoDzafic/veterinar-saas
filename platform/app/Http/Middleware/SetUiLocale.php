<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the UI locale. Serbian Latin (`sr`) is the default and is never
 * silently turned into Cyrillic: `sr-Cyrl` is used only when explicitly requested
 * (query `lang`, session, or an explicit `sr-Cyrl` Accept-Language tag).
 */
class SetUiLocale
{
    public const SUPPORTED = ['sr', 'bs', 'hr', 'sl', 'mk', 'en', 'sr-Cyrl'];

    public const DEFAULT = 'sr';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolve($request);

        App::setLocale($locale);
        // Carbon 'sr' is Latin; Cyrillic needs the explicit sr_Cyrl variant.
        Carbon::setLocale($locale === 'sr-Cyrl' ? 'sr_Cyrl' : $locale);

        $response = $next($request);
        $response->headers->set('Content-Language', $locale);

        return $response;
    }

    public function resolve(Request $request): string
    {
        $explicit = $request->query('lang');
        if (is_string($explicit) && ($found = self::normalize($explicit)) !== null) {
            return $found;
        }

        if ($request->hasSession()) {
            $stored = $request->session()->get('ui_locale');
            if (is_string($stored) && ($found = self::normalize($stored)) !== null) {
                return $found;
            }
        }

        foreach ($this->acceptedLanguages($request) as $tag) {
            if (($found = self::normalize($tag)) !== null) {
                return $found;
            }
        }

        return self::DEFAULT;
    }

    /** Map a BCP-47-ish tag to a supported locale; plain `sr` and `sr-Latn`/`sr-RS` stay Latin. */
    public static function normalize(string $tag): ?string
    {
        $tag = str_replace('_', '-', trim($tag));
        $lower = strtolower($tag);

        if ($lower === 'sr-cyrl' || str_starts_with($lower, 'sr-cyrl-')) {
            return 'sr-Cyrl';
        }

        $primary = explode('-', $lower)[0];

        return in_array($primary, ['sr', 'bs', 'hr', 'sl', 'mk', 'en'], true) ? $primary : null;
    }

    /** @return list<string> */
    protected function acceptedLanguages(Request $request): array
    {
        $header = (string) $request->header('Accept-Language', '');
        $tags = [];
        foreach (explode(',', $header) as $i => $part) {
            $bits = explode(';q=', trim($part));
            if ($bits[0] === '' || $bits[0] === '*') {
                continue;
            }
            $tags[] = [$bits[0], isset($bits[1]) ? (float) $bits[1] : 1.0, $i];
        }
        usort($tags, fn ($a, $b) => [$b[1], $a[2]] <=> [$a[1], $b[2]]);

        return array_map(fn ($t) => $t[0], $tags);
    }
}
