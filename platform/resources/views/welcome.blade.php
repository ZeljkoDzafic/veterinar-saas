@php
    $months = trans('app.months_short');
    $initials = trans('app.months_initial');
    $cells = function (array $done, array $due, array $plan) use ($initials) {
        return collect(range(1, 12))->map(fn ($m) => [
            'label' => $initials[$m - 1],
            'state' => in_array($m, $done) ? 'done' : (in_array($m, $due) ? 'due' : (in_array($m, $plan) ? 'plan' : null)),
            'title' => trans('app.months_short')[$m - 1],
        ])->all();
    };
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('app.name') }}</title>
    <meta name="description" content="{{ __('app.tagline') }}">
    <meta name="theme-color" content="#1F4D3A">
    <meta name="color-scheme" content="light dark">
    <link rel="icon" href="{{ asset('brand/favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('brand/favicon-32.png') }}" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('brand/apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('brand/manifest.webmanifest') }}">
    <link rel="preload" href="{{ asset('brand/fonts/nunito-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('brand/brand.css') }}">
    <link rel="stylesheet" href="{{ asset('brand/site.css') }}">
</head>
<body>
<a class="skip" href="#sadrzaj">{{ __('app.skip_to_content') }}</a>
<div class="wrap">
    <header class="top">
        <a class="mv-wordmark" href="/" aria-label="{{ __('app.name') }}">@include('brand.mark', ['size' => 38])<span class="mv-wordmark-text"><span class="mv-wordmark-moj">Moj</span><span class="mv-wordmark-vet">Veterinar</span></span></a>
        <nav aria-label="{{ __('app.nav_menu') }}">
            <a href="#kucni-ljubimci">{{ __('app.nav_pets') }}</a>
            <a href="#gazdinstva">{{ __('app.nav_farms') }}</a>
            <a href="{{ route('directory.index') }}">{{ __('app.nav_directory') }}</a>
            <a href="#hitno">{{ __('app.emergency') }}</a>
        </nav>
        <span class="top-actions">
            <a class="mv-btn mv-btn-primary" href="{{ route('portal.login') }}">{{ __('app.owner_login') }}</a>
            <a class="mv-btn mv-btn-ghost" href="/practice">{{ __('app.staff_login') }}</a>
        </span>
    </header>

    <main id="sadrzaj">
        <section class="hero">
            <div>
                <span class="eyebrow">{{ __('app.hero_eyebrow') }}</span>
                <h1>{{ __('app.hero_title') }}</h1>
                <p class="lead">{{ __('app.tagline') }} {{ __('app.hero_lead') }}</p>
                <div class="actions">
                    <a class="mv-btn mv-btn-primary" href="{{ route('portal.login') }}">{{ __('app.owner_login') }}</a>
                    <a class="mv-btn mv-btn-ghost" href="{{ route('directory.index') }}">{{ __('app.cta_find_vet') }}</a>
                    <a class="mv-btn mv-btn-ghost" href="/practice">{{ __('app.cta_practice') }}</a>
                </div>
            </div>
            <div class="stage">
                <div class="backdrop" aria-hidden="true"></div>
                <div class="peek" aria-hidden="true">@include('brand.animal', ['type' => 'cat', 'class' => 'mv-animal'])</div>
                <article class="mv-id" aria-label="{{ __('app.card_label') }}">
                    <div class="mv-id-top"><span>{{ __('app.card_title') }}</span><span class="sample-tag">{{ __('app.card_sample') }}</span></div>
                    <div class="mv-id-body">
                        <div class="mv-id-photo">@include('brand.animal', ['type' => 'dog', 'class' => 'mv-animal'])</div>
                        <div>
                            <p class="mv-id-name">{{ __('app.card_demo_name') }}</p>
                            <p class="mv-id-sub">{{ __('app.card_demo_species') }}</p>
                        </div>
                    </div>
                    <dl class="mv-id-fields">
                        <div><dt>{{ __('app.card_born') }}</dt><dd>{{ __('app.card_demo_born') }}</dd></div>
                        <div><dt>{{ __('app.card_chip') }}</dt><dd class="mono">{{ __('app.card_demo_chip') }}</dd></div>
                    </dl>
                </article>
                <div class="ribbon">
                    <p class="mv-strip-label">{{ __('app.card_next') }}<small>{{ __('app.card_next_value') }}</small></p>
                    <x-brand.strip :cells="$cells([1, 4], [8], [11])" :label="__('app.tape_label')" />
                </div>
            </div>
        </section>
    </main>
</div>

<section class="band" aria-labelledby="traka">
    <div class="wrap band-grid">
        <div class="sec-head" style="margin:0">
            <h2 id="traka">{{ __('app.strip_title') }}</h2>
            <p>{{ __('app.strip_text') }}</p>
            <ul class="mv-legend">
                <li><i></i>{{ __('app.legend_done') }}</li>
                <li><i class="due"></i>{{ __('app.legend_due') }}</li>
                <li><i class="plan"></i>{{ __('app.legend_plan') }}</li>
            </ul>
        </div>
        <div>
            <div class="pets-rows">
                <div class="pet-row">
                    <div class="av">@include('brand.animal', ['type' => 'dog', 'class' => 'mv-animal'])</div>
                    <div>
                        <p class="mv-strip-label">{{ __('app.strip_pet_1') }}<small>{{ __('app.strip_pet_1_note') }}</small></p>
                        <x-brand.strip :cells="$cells([1, 4], [8], [11])" :label="__('app.tape_label').': '.__('app.strip_pet_1')" />
                    </div>
                </div>
                <div class="pet-row">
                    <div class="av">@include('brand.animal', ['type' => 'cat', 'class' => 'mv-animal'])</div>
                    <div>
                        <p class="mv-strip-label">{{ __('app.strip_pet_2') }}<small>{{ __('app.strip_pet_2_note') }}</small></p>
                        <x-brand.strip :cells="$cells([2, 9], [12], [5])" :label="__('app.tape_label').': '.__('app.strip_pet_2')" />
                    </div>
                </div>
            </div>
            <p class="fine">{{ __('app.strip_sample_note') }}</p>
        </div>
    </div>
</section>

<section class="pets" id="kucni-ljubimci" aria-labelledby="pets-h">
    <div class="wrap">
        <div class="sec-head">
            <h2 id="pets-h">{{ __('app.pets_title') }}</h2>
            <p>{{ __('app.pets_lead') }}</p>
        </div>
        <ol class="rule-list">
            @foreach([1, 2, 3] as $i)
                <li><h3>{{ __("app.pets_{$i}_title") }}</h3><p>{{ __("app.pets_{$i}_text") }}</p></li>
            @endforeach
        </ol>
        <p class="sec-cta"><a class="mv-btn mv-btn-primary" href="{{ route('portal.login') }}">{{ __('app.cta_open_portal') }}</a> <a class="mv-btn mv-btn-ghost" href="{{ route('directory.pets') }}">{{ __('app.cta_find_vet_pets') }}</a></p>
    </div>
</section>

<section class="farms" id="gazdinstva" aria-labelledby="farms-h">
    <div class="wrap">
        <div class="herd" aria-hidden="true">
            @foreach(['cow', 'horse', 'sheep', 'hen'] as $t)
                <figure>@include('brand.animal', ['type' => $t, 'class' => 'mv-animal'])<figcaption>{{ __("app.species_{$t}") }}</figcaption></figure>
            @endforeach
        </div>
        <div class="farm-grid">
            <div class="sec-head" style="margin:0">
                <h2 id="farms-h">{{ __('app.farms_title') }}</h2>
                <p>{{ __('app.farms_lead') }}</p>
            </div>
            <ul class="rows">
                <li><span class="ico" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg></span>
                    <div><h3>{{ __('app.farms_1_title') }}</h3><p>{{ __('app.farms_1_text') }}</p></div></li>
                <li><span class="ico" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/></svg></span>
                    <div><h3>{{ __('app.farms_2_title') }}</h3><p>{{ __('app.farms_2_text') }}</p></div></li>
                <li><span class="ico" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 3h6M10 3v6l-5 9a2 2 0 0 0 2 3h10a2 2 0 0 0 2-3l-5-9V3"/><path d="M8 15h8"/></svg></span>
                    <div><h3>{{ __('app.farms_3_title') }}</h3><p>{{ __('app.farms_3_text') }}</p></div></li>
            </ul>
        </div>
        <p class="sec-cta"><a class="mv-btn mv-btn-primary" href="{{ route('portal.login') }}">{{ __('app.cta_open_portal') }}</a> <a class="mv-btn mv-btn-ghost" href="{{ route('directory.farmers') }}">{{ __('app.cta_find_vet_farms') }}</a></p>
    </div>
</section>

<section class="emergency" id="hitno" aria-labelledby="hitno-h">
    <div class="wrap">
        <div class="box">
            <div><h2 id="hitno-h">{{ __('app.emergency_title') }}</h2><p>{{ __('app.emergency_call_first') }}</p></div>
            <span class="pill">{{ __('app.emergency_cta') }}</span>
        </div>
    </div>
</section>

<footer>
    <div class="wrap">
        <div>
            <span class="mv-wordmark"><span class="mv-wordmark-text"><span class="mv-wordmark-moj">Moj</span><span class="mv-wordmark-vet">Veterinar</span></span></span>
            <p style="margin-top:.6rem">{{ __('app.footer_note') }}</p>
        </div>
        <nav aria-label="{{ __('app.footer_privacy') }}">
            <a href="{{ route('owner-request.form') }}">{{ __('app.footer_privacy') }}</a><a href="{{ route('public.api-docs') }}">{{ __('app.footer_api') }}</a><a href="/practice">{{ __('app.staff_login') }}</a>
        </nav>
    </div>
</footer>
</body>
</html>
