<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <style>
        :root { --forest:#1F4D3A; --cream:#FBF7F0; --ink:#1C2A23; --orange:#B84E12; --card:#fff; --muted:#4A5A51; }
        @media (prefers-color-scheme: dark) { :root { --cream:#0B1D16; --ink:#F3E9D7; --card:#122E23; --muted:#B9C7BE; --forest:#7FB89B; } }
        body { margin:0; background:var(--cream); color:var(--ink); font-family:system-ui,sans-serif; line-height:1.5; }
        main { max-width:26rem; margin:8vh auto; padding:24px 16px; background:var(--card); border-radius:16px; }
        h1 { color:var(--forest); font-size:1.5rem; margin-top:0; }
        label { display:block; font-weight:600; margin:16px 0 6px; }
        input { width:100%; padding:.8rem; font-size:1.2rem; letter-spacing:.3em; border:1px solid var(--muted); border-radius:8px; box-sizing:border-box; }
        button { margin-top:16px; padding:.8rem 1.4rem; background:var(--orange); color:#fff; border:0; border-radius:999px; font-weight:600; }
        button.link { background:none; color:var(--forest); text-decoration:underline; padding:0; }
        .err { color:#b00020; } .ok { color:var(--forest); } .muted { color:var(--muted); word-break:break-all; font-size:.85rem; }
    </style>
</head>
<body><main>@yield('content')</main></body>
</html>
