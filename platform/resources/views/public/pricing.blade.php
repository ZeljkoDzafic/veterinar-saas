@php
    $pageUrl = route('pricing');
    $title = __('pricing.meta_title');
    $description = __('pricing.meta_description');
    $ogImage = asset('brand/icon-512.png');
    $schema = $offers === [] ? null : [
        '@context' => 'https://schema.org',
        '@type' => 'SoftwareApplication',
        'name' => __('app.name'),
        'applicationCategory' => 'BusinessApplication',
        'inLanguage' => str_replace('_', '-', $locale),
        'offers' => $offers,
    ];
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
    <meta property="og:image:alt" content="{{ __('pricing.og_image_alt') }}">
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
    <link rel="stylesheet" href="{{ asset('brand/pricing.css') }}">
    @if($schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
</head>
<body>
<a class="skip" href="#sadrzaj">{{ __('app.skip_to_content') }}</a>
<div class="wrap">
    <x-site.header />

    <main id="sadrzaj" class="pr">
        <section class="pr-intro">
            <span class="eyebrow">{{ __('pricing.eyebrow') }}</span>
            <h1>{{ __('pricing.title') }}</h1>
            <p class="lead">{{ __('pricing.lead') }}</p>
        </section>

        @unless($anyPrice)
            <p class="pr-pending" data-testid="pricing-pending">{{ __('pricing.pending') }}</p>
        @endunless

        <x-pricing.plans />

        <p class="pr-note">{{ __('pricing.tax_note') }}</p>

        @if(config('pricing.contact_email'))
            <section class="pr-contact" aria-labelledby="contact-h">
                <h2 id="contact-h">{{ __('pricing.contact_title') }}</h2>
                <p>{{ __('pricing.contact_text') }}</p>
                <p class="sec-cta"><a class="mv-btn mv-btn-primary" href="mailto:{{ config('pricing.contact_email') }}">{{ __('pricing.cta_contact') }}</a></p>
            </section>
        @endif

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
