<header class="top">
    <a class="mv-wordmark" href="{{ route('home') }}" aria-label="{{ __('app.name') }}">@include('brand.mark', ['size' => 38])<span class="mv-wordmark-text"><span class="mv-wordmark-moj">Moj</span><span class="mv-wordmark-vet">Veterinar</span></span></a>
    <nav aria-label="{{ __('app.nav_menu') }}">
        <a href="{{ route('home') }}#kucni-ljubimci">{{ __('app.nav_pets') }}</a>
        <a href="{{ route('home') }}#gazdinstva">{{ __('app.nav_farms') }}</a>
        <a href="{{ route('how-it-works') }}" @if(request()->routeIs('how-it-works')) aria-current="page" @endif>{{ __('app.nav_how') }}</a>
        <a href="{{ route('pricing') }}" @if(request()->routeIs('pricing')) aria-current="page" @endif>{{ __('app.nav_pricing') }}</a>
        <a href="{{ route('directory.index') }}">{{ __('app.nav_directory') }}</a>
        <a href="{{ route('home') }}#hitno">{{ __('app.emergency') }}</a>
    </nav>
    <span class="top-actions">
        <a class="mv-btn mv-btn-primary" href="{{ route('portal.login') }}">{{ __('app.owner_login') }}</a>
        <a class="mv-btn mv-btn-ghost" href="/practice">{{ __('app.staff_login') }}</a>
    </span>
</header>
