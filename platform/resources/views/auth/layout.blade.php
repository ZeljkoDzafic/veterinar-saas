<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="color-scheme" content="light dark">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('brand/favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('brand/brand.css') }}">
    <link rel="stylesheet" href="{{ asset('brand/page.css') }}">
    <style>input[name=code] { letter-spacing:.3em; font-size:1.2rem; }</style>
</head>
<body><div class="wrap"><a class="brand mv-wordmark" href="/" aria-label="{{ __('app.name') }}">@include('brand.mark', ['size' => 36])<span class="mv-wordmark-text"><span class="mv-wordmark-moj">Moj</span><span class="mv-wordmark-vet">Veterinar</span></span></a><main class="card">@yield('content')</main></div></body>
</html>
