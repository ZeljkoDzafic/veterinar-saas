<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ __('portal_web.offline.title') }} | Moj Veterinar</title>
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#1F4D3A">
    <link rel="stylesheet" href="{{ asset('brand/brand.css') }}">
    <link rel="stylesheet" href="{{ asset('brand/portal.css') }}">
</head>
<body class="pw pw-plain">
<main class="pw-narrow pw-center" id="main">
    <div class="mv-empty">
        @include('brand.animal', ['type' => 'dog', 'class' => 'mv-animal'])
        <h1>{{ __('portal_web.offline.title') }}</h1>
        <p>{{ __('portal_web.offline.text') }}</p>
        <p class="pw-muted">{{ __('portal_web.offline.privacy') }}</p>
        <a class="mv-btn mv-btn-primary" href="{{ url('/moj-portal') }}">{{ __('portal_web.offline.retry') }}</a>
    </div>
</main>
</body>
</html>
