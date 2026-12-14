<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\View\Components\VideoEmbed;
use Illuminate\Contracts\View\View;

/** Public "How it works" page: steps with screenshots for clinics and for owners, video, FAQ. */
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

            $poster = collect($images)->firstWhere('name', config("how_it_works.posters.{$audience}"));
            $transcript = config("how_it_works.transcripts.{$audience}");

            $audiences[$audience] = [
                'title' => trans("how_it_works.{$audience}.title"),
                'lead' => trans("how_it_works.{$audience}.lead"),
                'video_title' => trans("how_it_works.{$audience}.video_title"),
                'video_id' => $this->videoId($audience, $locale),
                'poster' => $poster === null ? null : asset("brand/how-it-works/{$poster['name']}-640.webp"),
                'poster_width' => $poster === null ? null : 640,
                'poster_height' => $poster === null ? null : (int) round(640 * $poster['height'] / $poster['width']),
                'transcript' => is_string($transcript) && $transcript !== '' ? $transcript : null,
                'steps' => $steps,
            ];
        }

        return view('public.how-it-works', ['audiences' => $audiences, 'locale' => $locale]);
    }

    /** Locale-specific ID first, then the default one; invalid or empty means "video soon". */
    private function videoId(string $audience, string $locale): ?string
    {
        foreach ([$locale, 'default'] as $key) {
            $id = config("how_it_works.videos.{$audience}.{$key}");
            if (is_string($id) && VideoEmbed::isValidId($id)) {
                return $id;
            }
        }

        return null;
    }
}
