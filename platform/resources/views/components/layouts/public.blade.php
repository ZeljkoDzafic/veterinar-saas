@props(['title' => null, 'wide' => false])
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="referrer" content="no-referrer">
    <title>{{ $title ?? __('app.name') }} | {{ __('app.name') }}</title>
    <link rel="icon" href="{{ asset('brand/favicon.svg') }}" type="image/svg+xml">
    <style>
        :root { --forest:#1F4D3A; --sand:#F3E9D7; --cream:#FBF7F0; --ink:#1C2A23; --orange:#B84E12; --card:#FFFFFF; --muted:#4A5A51; }
        @media (prefers-color-scheme: dark) { :root { --cream:#0B1D16; --ink:#F3E9D7; --card:#122E23; --muted:#B9C7BE; --forest:#7FB89B; } }
        * { box-sizing: border-box; }
        body { margin:0; background:var(--cream); color:var(--ink); font-family:system-ui,-apple-system,'Segoe UI',sans-serif; line-height:1.6; }
        .wrap { max-width:36rem; margin:0 auto; padding:24px 16px 64px; }
        .brand { display:inline-flex; align-items:center; gap:.6rem; font-weight:800; font-size:1.2rem; color:var(--forest); text-decoration:none; margin-bottom:24px; }
        .card { background:var(--card); border-radius:20px; padding:24px; box-shadow:0 1px 2px rgb(28 42 35 / .06), 0 18px 40px -24px rgb(28 42 35 / .35); }
        h1 { font-size:1.6rem; line-height:1.2; margin:0 0 12px; color:var(--forest); }
        p { color:var(--muted); margin:0 0 16px; }
        label { display:block; font-weight:600; margin:16px 0 6px; color:var(--ink); }
        input[type=email] { width:100%; padding:.75rem; border:1px solid var(--muted); border-radius:10px; font:inherit; background:var(--card); color:var(--ink); }
        .choice { display:flex; align-items:center; gap:.6rem; font-weight:400; margin:8px 0; }
        .btn { display:inline-block; margin-top:20px; padding:.8rem 1.4rem; border:0; border-radius:999px; background:var(--orange); color:#fff; font:inherit; font-weight:600; cursor:pointer; text-decoration:none; }
        .btn-ghost { background:transparent; color:var(--forest); border:2px solid var(--forest); }
        .op { padding:12px 0; border-top:1px solid rgb(74 90 81 / .25); } .op code { font-size:.9rem; color:var(--ink); }
        .badge { display:inline-block; margin-left:8px; padding:0 .55rem; border-radius:999px; background:var(--sand); color:var(--forest); font-size:.75rem; }
        .error { color:#b00020; font-size:.9rem; }
        :focus-visible { outline:3px solid #E8873F; outline-offset:3px; }
    </style>
</head>
<body>
<div class="wrap" @if($wide) style="max-width:56rem" @endif>
    <a class="brand" href="/">@include('brand.mark', ['size' => 32])<span>{{ __('app.name') }}</span></a>
    <main class="card">
        {{ $slot }}
    </main>
</div>
</body>
</html>
