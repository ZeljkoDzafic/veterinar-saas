@php
    $pageUrl = route('how-it-works');
    $title = __('how_it_works.meta_title');
    $description = __('how_it_works.meta_description');
    $ogImage = asset('brand/icon-512.png');
    $howTo = collect($audiences)->map(fn ($a) => [
        '@context' => 'https://schema.org',
        '@type' => 'HowTo',
        'name' => $a['title'],
        'description' => $a['lead'],
        'inLanguage' => str_replace('_', '-', $locale),
        'step' => collect($a['steps'])->values()->map(fn ($s, $i) => array_filter([
            '@type' => 'HowToStep',
            'position' => $i + 1,
            'name' => $s['title'],
            'text' => $s['text'],
            'image' => $s['image']['src'] ?? null,
        ]))->all(),
    ])->values();
    $privacyLink = '<a href="'.e(route('owner-request.form')).'">'.e(__('how_it_works.faq_privacy_link')).'</a>';
    $locales = ['sr' => 'SR', 'sr-Cyrl' => 'CP', 'bs' => 'BS', 'hr' => 'HR', 'en' => 'EN'];
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', $locale) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $pageUrl }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ __('app.name') }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $pageUrl }}">
    <meta property="og:locale" content="{{ str_replace('-', '_', $locale === 'sr-Cyrl' ? 'sr_RS' : $locale) }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:alt" content="{{ __('how_it_works.og_image_alt') }}">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ $title }}">
    <meta name="twitter:description" content="{{ $description }}">
    <meta name="theme-color" content="#1F4D3A">
    <meta name="color-scheme" content="light dark">
    <link rel="icon" href="{{ asset('brand/favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('brand/favicon-32.png') }}" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('brand/apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('brand/manifest.webmanifest') }}">
    <link rel="preload" href="{{ asset('brand/fonts/nunito-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('brand/brand.css') }}">
    <link rel="stylesheet" href="{{ asset('brand/site.css') }}">
    <link rel="stylesheet" href="{{ asset('brand/how-it-works.css') }}">
    @foreach($howTo as $schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endforeach
</head>
<body>
<a class="skip" href="#sadrzaj">{{ __('app.skip_to_content') }}</a>
<div class="wrap">
    <x-site.header />

    <main id="sadrzaj" class="hiw">
        <section class="hiw-intro">
            <span class="eyebrow">{{ __('how_it_works.eyebrow') }}</span>
            <h1>{{ __('how_it_works.title') }}</h1>
            <p class="lead">{{ __('how_it_works.lead') }}</p>
            <nav class="hiw-jump" aria-label="{{ __('how_it_works.jump_label') }}">
                <a class="mv-btn mv-btn-primary" href="#ordinacije">{{ __('how_it_works.audience_practice') }}</a>
                <a class="mv-btn mv-btn-ghost" href="#vlasnici">{{ __('how_it_works.audience_owner') }}</a>
            </nav>
            <p class="fine">{{ __('how_it_works.demo_note') }}</p>
        </section>

        <section class="hiw-product-video" aria-labelledby="video-h">
            <h2 id="video-h">{{ __('how_it_works.video_heading') }}</h2>
            <div class="hiw-video">
                <x-video-embed :provider="$video['provider']" :id="$video['id']" :title="__('how_it_works.video_title')" :poster="$video['poster']" :poster-width="$video['poster_width']" :poster-height="$video['poster_height']" :transcript="$video['transcript']" :credit="$video['id'] ? __('how_it_works.video_music', ['track' => $video['music']]) : null" :lang="$locale" />
            </div>
        </section>

        @foreach($audiences as $key => $a)
            @php $anchor = $key === 'practice' ? 'ordinacije' : 'vlasnici'; @endphp
            <section class="hiw-audience" id="{{ $anchor }}" aria-labelledby="{{ $anchor }}-h">
                <div class="sec-head">
                    <h2 id="{{ $anchor }}-h">{{ $a['title'] }}</h2>
                    <p>{{ $a['lead'] }}</p>
                </div>

                <ol class="hiw-steps">
                    @foreach($a['steps'] as $i => $step)
                        <li class="hiw-step">
                            <div class="hiw-copy">
                                <span class="hiw-num">{{ __('how_it_works.step', ['n' => $i + 1]) }}</span>
                                <h3>{{ $step['title'] }}</h3>
                                <p>{{ $step['text'] }}</p>
                            </div>
                            @if($step['image'])
                                <img class="hiw-shot" src="{{ $step['image']['src'] }}" srcset="{{ $step['image']['srcset'] }}" sizes="(min-width: 60rem) 42rem, 100vw" width="{{ $step['image']['width'] }}" height="{{ $step['image']['height'] }}" alt="{{ $step['alt'] }}" loading="{{ $key === 'practice' && $i === 0 ? 'eager' : 'lazy' }}" decoding="async">
                            @endif
                        </li>
                    @endforeach
                </ol>

            </section>
        @endforeach

        <section class="hiw-cta" aria-labelledby="cta-h">
            <h2 id="cta-h">{{ __('how_it_works.cta_title') }}</h2>
            <p>{{ __('how_it_works.cta_lead') }}</p>
            <div class="cta-grid">
                <div>
                    <h3>{{ __('how_it_works.audience_practice') }}</h3>
                    <p class="sec-cta"><a class="mv-btn mv-btn-primary" href="/practice">{{ __('how_it_works.cta_practice') }}</a> <a class="mv-btn mv-btn-ghost" href="{{ route('directory.add') }}">{{ __('how_it_works.cta_practice_add') }}</a></p>
                </div>
                <div>
                    <h3>{{ __('how_it_works.audience_owner') }}</h3>
                    <p class="sec-cta"><a class="mv-btn mv-btn-primary" href="{{ route('portal.login') }}">{{ __('how_it_works.cta_owner') }}</a> <a class="mv-btn mv-btn-ghost" href="{{ route('directory.index') }}">{{ __('how_it_works.cta_owner_find') }}</a></p>
                </div>
            </div>
        </section>

        <section class="hiw-faq" aria-labelledby="faq-h">
            <h2 id="faq-h">{{ __('how_it_works.faq_title') }}</h2>
            @foreach(trans('how_it_works.faq') as $item)
                <details>
                    <summary>{{ $item['q'] }}</summary>
                    <p>{!! str_replace(':link', $privacyLink, e($item['a'])) !!}</p>
                </details>
            @endforeach
        </section>

        <p class="hiw-lang" aria-label="{{ __('how_it_works.languages') }}">
            @foreach($locales as $code => $label)
                @if($code === $locale)<strong aria-current="true">{{ $label }}</strong>@else<a href="{{ $pageUrl }}?lang={{ $code }}" hreflang="{{ $code }}" lang="{{ $code }}">{{ $label }}</a>@endif
            @endforeach
        </p>
    </main>
</div>

<x-site.footer />
</body>
</html>
