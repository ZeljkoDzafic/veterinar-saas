<x-directory.layout :title="$p->name.' – '.$p->city" :description="$description" :canonical="route('directory.show', $p->slug)" :jsonld="$jsonld">
    <nav class="dir-crumbs" aria-label="breadcrumb"><a href="{{ route('directory.index') }}">{{ __('directory.nav.all') }}</a> / <a href="{{ route('directory.city', $p->city_slug) }}">{{ $p->city }}</a></nav>
    <article class="dir-profile">
        <header>
            <h1>{{ $p->name }}</h1>
            <p class="dir-meta">{{ __('directory.kind.'.$p->kind) }} · {{ $p->city }}@if($p->canton), {{ $p->canton }}@endif @if($p->entity)· {{ $p->entity }}@endif</p>
            @if($p->isClaimed())
                <p class="dir-banner dir-banner-ok">{{ __('directory.claimed.banner') }}</p>
            @else
                <p class="dir-banner">{{ __('directory.unclaimed.banner') }}
                    <a href="{{ route('directory.claim', $p->slug) }}">{{ __('directory.unclaimed.cta') }}</a></p>
            @endif
        </header>
        @if($p->has_emergency)<p class="dir-emergency">{{ __('directory.profile.emergency') }} @if($p->phone)<a href="tel:{{ preg_replace('/[^+0-9]/', '', $p->phone) }}">{{ $p->phone }}</a>@endif</p>@endif
        <dl class="dir-facts">
            @if($p->address)<dt>{{ __('directory.profile.address') }}</dt><dd>{{ $p->address }}, {{ $p->city }}
                <a href="https://www.openstreetmap.org/search?query={{ urlencode($p->address.', '.$p->city.', Bosna i Hercegovina') }}" rel="noopener nofollow" target="_blank">{{ __('directory.profile.map') }}</a></dd>@endif
            @if($p->phone)<dt>{{ __('directory.profile.phone') }}</dt><dd><a href="tel:{{ preg_replace('/[^+0-9]/', '', $p->phone) }}">{{ $p->phone }}</a></dd>@endif
            @if($p->email)<dt>{{ __('directory.profile.email') }}</dt><dd><a href="mailto:{{ $p->email }}">{{ $p->email }}</a></dd>@endif
            @if($p->websiteUrl())<dt>{{ __('directory.profile.web') }}</dt><dd><a href="{{ $p->websiteUrl() }}" rel="noopener nofollow" target="_blank">{{ $p->website }}</a></dd>@endif
            @if($p->working_hours)<dt>{{ __('directory.profile.hours') }}</dt><dd>{{ $p->working_hours }}</dd>@endif
            @if($p->serves_pets || $p->serves_livestock)<dt>{{ __('directory.profile.animals') }}</dt><dd>{{ collect([$p->serves_pets ? __('directory.tag.pets') : null, $p->serves_livestock ? __('directory.tag.livestock') : null])->filter()->implode(', ') }}</dd>@endif
        </dl>
        @unless($p->isComplete())<p class="dir-note">{{ __('directory.profile.incomplete') }}</p>@endunless
        <p class="dir-note"><a href="{{ route('directory.correction', $p->slug) }}">{{ __('directory.correction.link') }}</a></p>
    </article>
</x-directory.layout>
