<link rel="manifest" href="{{ asset('brand/manifest.webmanifest') }}">
<meta name="theme-color" content="#1F4D3A">
<meta name="application-name" content="Moj Veterinar">
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=nunito:700,800" rel="stylesheet">
<style>
    /* Moj Veterinar: rounded headings, soft shapes, warm shadows. */
    :root { --mv-radius: 1rem; --mv-shadow: 0 1px 2px rgb(28 42 35 / .06), 0 8px 24px -12px rgb(28 42 35 / .18); }
    .fi-header-heading, .fi-section-header-heading, .fi-simple-header-heading, .fi-logo, h1, h2 {
        font-family: 'Nunito', ui-rounded, 'Figtree', system-ui, sans-serif; font-weight: 800; letter-spacing: -.01em;
    }
    .fi-section, .fi-ta-ctn, .fi-wi-stats-overview-stat, .fi-fo-field-wrp .fi-input-wrp, .fi-simple-main, .fi-modal-window {
        border-radius: var(--mv-radius) !important; box-shadow: var(--mv-shadow);
    }
    .fi-btn { border-radius: .75rem; }
    .fi-badge { border-radius: 999px; }
    body { background-color: #FBF7F0; }
    .dark body { background-color: #0B1D16; }
    :focus-visible { outline: 3px solid #E8873F; outline-offset: 2px; }
    @media (prefers-reduced-motion: reduce) { * { animation: none !important; transition: none !important; } }
</style>
