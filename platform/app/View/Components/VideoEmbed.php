<?php

namespace App\View\Components;

use App\Http\Middleware\VideoEmbedCsp;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Privacy-friendly video: a poster and a play button. The YouTube iframe (youtube-nocookie.com) is
 * created by public/brand/video-embed.js only after a click, so no request goes to Google before it.
 * With no (or an invalid) ID it renders a "Video coming soon" box with no iframe and no script.
 *
 * Usage: <x-video-embed :id="$id" :title="$title" :poster="asset(...)" :transcript="$url" lang="sr" />
 */
class VideoEmbed extends Component
{
    public ?string $videoId;

    public function __construct(
        public string $title,
        ?string $id = null,
        public ?string $poster = null,
        public ?int $posterWidth = null,
        public ?int $posterHeight = null,
        public ?string $transcript = null,
        public string $lang = 'en',
    ) {
        $this->videoId = self::isValidId($id) ? $id : null;
    }

    public static function isValidId(?string $id): bool
    {
        return $id !== null && preg_match('/^[A-Za-z0-9_-]{11}$/', $id) === 1;
    }

    /** YouTube's hl parameter takes a two-letter language; sr-Cyrl falls back to sr. */
    public function hl(): string
    {
        return strtolower(explode('-', $this->lang)[0]);
    }

    public function render(): View
    {
        if ($this->videoId !== null) {
            request()->attributes->set(VideoEmbedCsp::ATTRIBUTE, true);
        }

        return view('components.video-embed');
    }
}
