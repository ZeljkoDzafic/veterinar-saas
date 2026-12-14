@once
    <link rel="stylesheet" href="{{ asset('brand/video-embed.css') }}">
@endonce
@if($videoId !== null)
    @once
        <script src="{{ asset('brand/video-embed.js') }}" defer></script>
    @endonce
    <figure class="mv-video">
        <div class="mv-video-frame" data-video-embed data-video-id="{{ $videoId }}" data-title="{{ $title }}" data-hl="{{ $hl() }}">
            <button type="button" class="mv-video-play" data-video-play aria-label="{{ __('how_it_works.video_play', ['title' => $title]) }}">
                @if($poster)<img src="{{ $poster }}" alt="" loading="lazy" decoding="async" @if($posterWidth && $posterHeight) width="{{ $posterWidth }}" height="{{ $posterHeight }}" @endif>@endif
                <span class="mv-video-icon" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg></span>
            </button>
            <noscript><a href="https://www.youtube.com/watch?v={{ $videoId }}" rel="noopener noreferrer">{{ __('how_it_works.video_noscript') }}</a></noscript>
        </div>
        <figcaption>
            <span>{{ __('how_it_works.video_privacy') }}</span>
            @if($transcript)<a href="{{ $transcript }}" rel="noopener">{{ __('how_it_works.video_transcript') }}</a>@endif
        </figcaption>
    </figure>
@else
    <figure class="mv-video mv-video-soon">
        <div class="mv-video-frame mv-video-empty" role="note">
            <strong>{{ __('how_it_works.video_soon') }}</strong>
            <span>{{ __('how_it_works.video_soon_text') }}</span>
        </div>
    </figure>
@endif
