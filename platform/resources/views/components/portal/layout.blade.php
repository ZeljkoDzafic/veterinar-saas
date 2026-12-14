@props(['title' => null, 'active' => null])
@php($ctx = $portalCtx ?? ['has_pets' => false, 'has_farms' => false, 'practices' => 1, 'practice' => null])
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title ? $title.' | ' : '' }}Moj Veterinar</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="{{ __('portal_web.pwa.description') }}">
    <meta name="theme-color" content="#1F4D3A">
    <meta name="color-scheme" content="light dark">
    <meta name="application-name" content="Moj Veterinar">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Moj Veterinar">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="referrer" content="no-referrer">
    <link rel="manifest" href="{{ url('/moj-portal/manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('brand/favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('brand/favicon-32.png') }}" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('brand/apple-touch-icon.png') }}">
    <link rel="preload" href="{{ asset('brand/fonts/figtree-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('brand/brand.css') }}">
    <link rel="stylesheet" href="{{ asset('brand/portal.css') }}">
    <script src="{{ asset('brand/portal.js') }}" defer></script>
</head>
<body class="pw">
<a class="pw-skip" href="#main">{{ __('portal_web.skip') }}</a>
<header class="pw-top">
    <a href="{{ route('portal.home') }}" class="mv-wordmark" aria-label="Moj Veterinar">@include('brand.mark', ['size' => 30])<span class="mv-wordmark-text"><span class="mv-wordmark-moj">Moj </span><span class="mv-wordmark-vet">Veterinar</span></span></a>
    @if(isset($portalOwner))
    <nav class="pw-tabs" aria-label="{{ __('portal_web.nav.label') }}">
        <a href="{{ route('portal.home') }}" @if($active === 'home') aria-current="page" @endif>@include('portal._icon', ['n' => 'home'])<span>{{ __('portal_web.nav.home') }}</span></a>
        @if($ctx['has_pets'])<a href="{{ route('portal.pets') }}" @if($active === 'pets') aria-current="page" @endif>@include('portal._icon', ['n' => 'paw'])<span>{{ __('portal_web.nav.pets') }}</span></a>@endif
        @if($ctx['has_farms'])<a href="{{ route('portal.farms') }}" @if($active === 'farms') aria-current="page" @endif>@include('portal._icon', ['n' => 'farm'])<span>{{ __('portal_web.nav.farms') }}</span></a>@endif
        <a href="{{ route('portal.appointments') }}" @if($active === 'appointments') aria-current="page" @endif>@include('portal._icon', ['n' => 'calendar'])<span>{{ __('portal_web.nav.appointments') }}</span></a>
        <a href="{{ route('portal.more') }}" @if($active === 'more') aria-current="page" @endif>@include('portal._icon', ['n' => 'menu'])<span>{{ __('portal_web.nav.more') }}</span></a>
    </nav>
    @if($ctx['practice'])<p class="pw-practice">{{ $ctx['practice'] }}</p>@endif
    @endif
</header>
<main id="main" class="pw-main">
    @include('portal._flash')
    {{ $slot }}
    <footer class="pw-footer">
        <span>{{ __('portal_web.footer.note') }}</span>
        <span class="pw-legal" aria-label="{{ __('legal.footer_label') }}"><x-legal.links :keys="['terms', 'privacy', 'cookies', 'request']" /></span>
        <span class="pw-langs">
            @foreach(['sr' => 'SR', 'sr-Cyrl' => 'СР', 'bs' => 'BS', 'hr' => 'HR', 'en' => 'EN'] as $code => $label)
                <a href="{{ route('portal.locale', $code) }}" hreflang="{{ $code }}" @if(app()->getLocale() === $code) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </span>
    </footer>
</main>
</body>
</html>
