<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\View\Components\VideoEmbed;
use Illuminate\Contracts\View\View;

/** Public "How it works" page: steps with screenshots for clinics and for owners, product video, FAQ. */
class HowItWorksController extends Controller
{
    private const AUDIENCES = ['practice', 'owner'];

    public function __invoke(): View
    {
        $locale = app()->getLocale();
        $audiences = [];

        foreach (self::AUDIENCES as $audience) {
            /** @var array<int, array{title: string, text: string, alt: string}> $copy */
            $copy = trans("how_it_works.{$audience}.steps");
            /** @var array<int, array{name: string, width: int, height: int}> $images */
            $images = config("how_it_works.images.{$audience}", []);

            $steps = [];
            foreach ($copy as $i => $step) {
                $image = $images[$i] ?? null;
                $steps[] = $step + ['image' => $image === null ? null : [
                    'src' => asset("brand/how-it-works/{$image['name']}-1280.webp"),
                    'srcset' => asset("brand/how-it-works/{$image['name']}-640.webp").' 640w, '.asset("brand/how-it-works/{$image['name']}-1280.webp").' 1280w',
                    'width' => $image['width'],
                    'height' => $image['height'],
                ]];
            }

            $audiences[$audience] = [
                'title' => trans("how_it_works.{$audience}.title"),
                'lead' => trans("how_it_works.{$audience}.lead"),
                'steps' => $steps,
            ];
        }

        return view('public.how-it-works', ['audiences' => $audiences, 'locale' => $locale, 'video' => $this->video($locale)]);
    }

    /**
     * The product video for the current locale, or null ("Video coming soon"). The site locale is mapped
     * to a video language (bs, hr and sr-Cyrl use sr); an unknown locale uses the fallback language.
     *
     * @return array{provider: string, id: ?string, lang: string, poster: ?string, poster_width: int, poster_height: int, transcript: ?string, music: string}
     */
    private function video(string $locale): array
    {
        /** @var array<string, mixed> $config */
        $config = config('how_it_works.video');
        $provider = is_string($config['provider'] ?? null) ? $config['provider'] : VideoEmbed::WISTIA;
        $lang = $config['locale_map'][$locale] ?? $config['fallback'] ?? 'en';
        $id = $config['ids'][$lang] ?? null;
        $id = is_string($id) && VideoEmbed::isValidId($id, $provider) ? $id : null;
        $transcript = $config['transcript'] ?? null;

        return [
            'provider' => $provider,
            'id' => $id,
            'lang' => $lang,
            'poster' => $id === null ? null : asset("brand/video/{$config['product']}-{$lang}-poster.jpg"),
            'poster_width' => (int) ($config['poster']['width'] ?? 960),
            'poster_height' => (int) ($config['poster']['height'] ?? 540),
            'transcript' => is_string($transcript) && $transcript !== '' ? $transcript : null,
            'music' => (string) ($config['music'] ?? ''),
        ];
    }
}
