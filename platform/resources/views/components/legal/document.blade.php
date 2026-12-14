@props(['page', 'title', 'description' => null])
@php
    $reviewed = (bool) config('legal.reviewed');
    $locale = app()->getLocale();
    $pageUrl = \App\Support\Legal\LegalPages::url($page);
    $locales = ['sr' => 'SR', 'sr-Cyrl' => 'СР', 'bs' => 'BS', 'hr' => 'HR', 'en' => 'EN'];
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', $locale) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | {{ __('app.name') }}</title>
    @if($description)<meta name="description" content="{{ $description }}">@endif
    @unless($reviewed)<meta name="robots" content="noindex,follow">@endunless
    <link rel="canonical" href="{{ $pageUrl }}">
    <meta name="theme-color" content="#1F4D3A">
    <meta name="color-scheme" content="light dark">
    <link rel="icon" href="{{ asset('brand/favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('brand/brand.css') }}">
    <link rel="stylesheet" href="{{ asset('brand/site.css') }}">
    <link rel="stylesheet" href="{{ asset('brand/legal.css') }}">
</head>
<body>
<a class="skip" href="#sadrzaj">{{ __('app.skip_to_content') }}</a>
<div class="wrap">
    <x-site.header />
    <main id="sadrzaj" class="legal">
        @unless($reviewed)
            <div class="legal-banner" role="note" data-legal-draft-banner>
                <strong>{{ __('legal.banner_title') }}</strong>
                <span>{{ __('legal.banner_text', ['pending' => config('legal.pending_tag')]) }}</span>
            </div>
        @endunless
        <nav class="legal-nav" aria-label="{{ __('legal.nav_label') }}">
            @foreach(\App\Support\Legal\LegalPages::keys() as $key)
                <a href="{{ \App\Support\Legal\LegalPages::url($key) }}" @if($key === $page) aria-current="page" @endif>{{ __('legal.nav.'.$key) }}</a>
            @endforeach
        </nav>
        {{ $slot }}
        <p class="legal-meta">{{ __('legal.version_line', ['version' => config('legal.version'), 'date' => config('legal.updated_at')]) }}</p>
        <p class="hiw-lang" aria-label="{{ __('legal.languages') }}">
            @foreach($locales as $code => $label)
                @if($code === $locale)<strong aria-current="true">{{ $label }}</strong>@else<a href="{{ $pageUrl }}?lang={{ $code }}" hreflang="{{ $code }}" lang="{{ $code }}">{{ $label }}</a>@endif
            @endforeach
        </p>
    </main>
</div>
<x-site.footer />
</body>
</html>
