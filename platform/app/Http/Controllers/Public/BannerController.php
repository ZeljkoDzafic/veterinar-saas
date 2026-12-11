<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\PromoBanner;
use Illuminate\Http\JsonResponse;

/** Aktivni promo baneri ambulante (`/public/{slug}/banners`, kontekst ambulante iz slug-a). */
class BannerController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => self::present(PromoBanner::query()->currentlyActive()->limit(50)->get())]);
    }

    /**
     * @param  iterable<int, PromoBanner>  $banners
     * @return list<array<string, mixed>>
     */
    public static function present(iterable $banners): array
    {
        return collect($banners)->map(fn (PromoBanner $b) => [
            'id' => $b->id,
            'title' => $b->title,
            'body' => $b->body,
            // Samo https: sirovi unos admina se ne vraća klijentu ako nije siguran URL.
            'image_url' => self::safeUrl($b->image_url),
            'link_url' => self::safeUrl($b->link_url),
            'service_id' => $b->service_id,
            'starts_at' => $b->starts_at,
            'ends_at' => $b->ends_at,
        ])->values()->all();
    }

    private static function safeUrl(?string $url): ?string
    {
        return $url !== null && preg_match('#^https://#i', $url) === 1 ? $url : null;
    }
}
