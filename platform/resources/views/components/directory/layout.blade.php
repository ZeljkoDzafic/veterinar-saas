@props(['title' => null, 'description' => null, 'canonical' => null, 'jsonld' => null, 'noindex' => false])
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' | ' : '' }}{{ __('directory.brand') }}</title>
    @if($description)<meta name="description" content="{{ $description }}">@endif
    @if($noindex)<meta name="robots" content="noindex,follow">@endif
    @if($canonical)<link rel="canonical" href="{{ $canonical }}">@endif
    <meta name="theme-color" content="#1F4D3A">
    <meta name="referrer" content="no-referrer">
    <link rel="icon" href="{{ asset('brand/favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('brand/fonts/figtree-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('brand/brand.css') }}">
    <link rel="stylesheet" href="{{ asset('brand/directory.css') }}">
    @if($jsonld)<script type="application/ld+json">{!! json_encode($jsonld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>@endif
</head>
<body class="dir">
<a class="dir-skip" href="#main">{{ __('directory.skip') }}</a>
<header class="dir-top">
    <a href="{{ route('directory.index') }}" class="mv-wordmark" aria-label="{{ __('directory.brand') }}">@include('brand.mark', ['size' => 36])<span class="mv-wordmark-text"><span class="mv-wordmark-moj">Moj</span><span class="mv-wordmark-vet">Veterinar</span></span></a>
    <nav aria-label="{{ __('directory.nav.label') }}">
        <a href="{{ route('directory.pets') }}">{{ __('directory.nav.pets') }}</a>
        <a href="{{ route('directory.farmers') }}">{{ __('directory.nav.farmers') }}</a>
        <a href="{{ route('directory.index') }}">{{ __('directory.nav.all') }}</a>
    </nav>
</header>
<main id="main" class="dir-wrap">
    {{ $slot }}
</main>
<footer class="dir-foot dir-wrap">
    <p>{{ __('directory.footer.data') }}</p>
    <p class="dir-legal" aria-label="{{ __('legal.footer_label') }}"><x-legal.links :keys="['terms', 'privacy', 'cookies', 'imprint', 'request']" /></p>
    <p class="dir-langs">
        @foreach(['sr' => 'SR', 'sr-Cyrl' => 'СР', 'bs' => 'BS', 'hr' => 'HR', 'en' => 'EN'] as $code => $label)
            <a href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}" hreflang="{{ $code }}" @if(app()->getLocale() === $code) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
    </p>
</footer>
</body>
</html>
