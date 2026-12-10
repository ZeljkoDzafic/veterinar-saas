<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('app.name') }}</title>
    <meta name="description" content="{{ __('app.tagline') }}">
    <meta name="theme-color" content="#1F4D3A">
    <link rel="icon" href="{{ asset('brand/favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('brand/apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('brand/manifest.webmanifest') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600|nunito:800" rel="stylesheet">
    <style>
        :root { --forest:#1F4D3A; --deep:#122E23; --sand:#F3E9D7; --cream:#FBF7F0; --ink:#1C2A23; --orange:#B84E12; --orange-soft:#E8873F; --card:#FFFFFF; --muted:#4A5A51;
                --shadow: 0 1px 2px rgb(28 42 35 / .06), 0 18px 40px -24px rgb(28 42 35 / .35); }
        @media (prefers-color-scheme: dark) { :root { --cream:#0B1D16; --ink:#F3E9D7; --card:#122E23; --muted:#B9C7BE; --sand:#183D2E; --forest:#7FB89B; } }
        * { box-sizing: border-box; }
        body { margin:0; background:var(--cream); color:var(--ink); font-family:'Figtree',system-ui,sans-serif; line-height:1.6; }
        .wrap { max-width:68rem; margin:0 auto; padding:0 16px; }
        header { display:flex; align-items:center; justify-content:space-between; padding:20px 0; }
        .brand { display:flex; align-items:center; gap:.6rem; font:800 1.35rem 'Nunito',ui-rounded,system-ui,sans-serif; color:var(--forest); text-decoration:none; }
        .btn { display:inline-block; padding:.85rem 1.4rem; border-radius:999px; font-weight:600; text-decoration:none; }
        .btn-primary { background:var(--orange); color:#fff; box-shadow:var(--shadow); }
        .btn-ghost { color:var(--forest); border:2px solid var(--forest); }
        .hero { display:grid; gap:32px; padding:40px 0 56px; align-items:center; }
        @media (min-width:56rem) { .hero { grid-template-columns:1.1fr .9fr; padding:72px 0 88px; } }
        h1 { font:800 clamp(2.4rem,6vw,4rem)/1.05 'Nunito',ui-rounded,system-ui,sans-serif; letter-spacing:-.02em; margin:0 0 16px; color:var(--forest); }
        .lead { font-size:1.2rem; color:var(--muted); max-width:34rem; margin:0 0 28px; }
        .actions { display:flex; flex-wrap:wrap; gap:12px; }
        .idcard { background:var(--sand); border-radius:32px; padding:28px; box-shadow:var(--shadow); position:relative; color:var(--forest); }
        .idcard .animals { display:flex; gap:16px; }
        .idcard svg { width:44%; height:auto; }
        .idcard dl { margin:16px 0 0; display:grid; grid-template-columns:auto 1fr; gap:4px 16px; color:var(--ink); font-size:.95rem; }
        .idcard dt { color:var(--muted); }
        .tape { display:flex; gap:6px; margin-top:18px; }
        .tape span { flex:1; height:10px; border-radius:999px; background:rgb(31 77 58 / .18); }
        .tape span.on { background:var(--forest); } .tape span.due { background:var(--orange-soft); }
        .cards { display:grid; gap:16px; padding-bottom:72px; }
        @media (min-width:48rem) { .cards { grid-template-columns:repeat(3,1fr); } }
        .card { background:var(--card); border-radius:24px; padding:24px; box-shadow:var(--shadow); }
        .card h2 { font:800 1.25rem 'Nunito',ui-rounded,system-ui,sans-serif; margin:0 0 8px; color:var(--forest); }
        .card p { margin:0; color:var(--muted); }
        .emergency { border:2px solid var(--orange); }
        footer { padding:32px 0 48px; color:var(--muted); font-size:.9rem; }
        :focus-visible { outline:3px solid var(--orange-soft); outline-offset:3px; }
        @media (prefers-reduced-motion: reduce) { * { transition:none !important; animation:none !important; } }
    </style>
</head>
<body>
<div class="wrap">
    <header>
        <a class="brand" href="/">@include('brand.mark', ['size' => 36])<span>{{ __('app.name') }}</span></a>
        <a class="btn btn-ghost" href="/practice">{{ __('app.staff_login') }}</a>
    </header>
    <main>
        <section class="hero">
            <div>
                <h1>{{ __('app.hero_title') }}</h1>
                <p class="lead">{{ __('app.tagline') }} {{ __('app.hero_lead') }}</p>
                <div class="actions">
                    <a class="btn btn-primary" href="/practice">{{ __('app.cta_practice') }}</a>
                </div>
            </div>
            <aside class="idcard" aria-label="{{ __('app.card_label') }}">
                <div class="animals">@include('brand.dog')@include('brand.cat')</div>
                <dl>
                    <dt>{{ __('app.card_owner') }}</dt><dd>—</dd>
                    <dt>{{ __('app.card_next') }}</dt><dd>{{ __('app.card_next_value') }}</dd>
                </dl>
                <div class="tape" role="img" aria-label="{{ __('app.tape_label') }}">
                    <span class="on"></span><span class="on"></span><span class="on"></span><span class="due"></span><span></span><span></span>
                </div>
            </aside>
        </section>
        <section class="cards">
            <article class="card emergency">
                <h2>{{ __('app.emergency') }}</h2>
                <p>{{ __('app.emergency_call_first') }}</p>
            </article>
            <article class="card">
                <h2>{{ __('app.feature_vaccines_title') }}</h2>
                <p>{{ __('app.feature_vaccines_text') }}</p>
            </article>
            <article class="card">
                <h2>{{ __('app.feature_record_title') }}</h2>
                <p>{{ __('app.feature_record_text') }}</p>
            </article>
        </section>
    </main>
    <footer>{{ __('app.name') }} · {{ __('app.footer_note') }}</footer>
</div>
</body>
</html>
