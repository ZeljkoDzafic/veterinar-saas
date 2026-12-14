@props(['title' => null, 'wide' => false])
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="referrer" content="no-referrer">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#1F4D3A">
    <title>{{ $title ?? __('app.name') }} | {{ __('app.name') }}</title>
    <link rel="icon" href="{{ asset('brand/favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('brand/brand.css') }}">
    <link rel="stylesheet" href="{{ asset('brand/page.css') }}">
</head>
<body>
<div class="wrap" @if($wide) style="max-width:56rem" @endif>
    <a class="brand mv-wordmark" href="/" aria-label="{{ __('app.name') }}">@include('brand.mark', ['size' => 36])<span class="mv-wordmark-text"><span class="mv-wordmark-moj">Moj</span><span class="mv-wordmark-vet">Veterinar</span></span></a>
    <main class="card">
        {{ $slot }}
    </main>
    <p class="legal-foot" aria-label="{{ __('legal.footer_label') }}"><x-legal.links :keys="['terms', 'privacy', 'cookies', 'imprint']" /></p>
</div>
</body>
</html>
