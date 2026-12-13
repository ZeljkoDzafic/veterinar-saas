<x-portal.layout :title="__('portal_web.nav.more')" active="more">
    <h1>{{ __('portal_web.nav.more') }}</h1>
    <ul class="pw-list">
        <li><a class="pw-item" href="{{ route('portal.register') }}"><strong>{{ __('portal_web.account.register') }}</strong></a></li>
        @foreach([['health', 'nav.health'], ['withdrawals', 'nav.withdrawals'], ['samples', 'nav.samples'], ['documents', 'nav.documents'], ['reminders', 'nav.reminders'], ['notifications', 'nav.notifications'], ['consents', 'nav.consents'], ['channels', 'nav.channels'], ['favorites', 'nav.favorites'], ['lost', 'nav.lost'], ['data', 'nav.data']] as [$r, $label])
            @continue($r === 'withdrawals' && ! $portalCtx['has_farms'])
            <li><a class="pw-item" href="{{ route('portal.'.$r) }}"><strong>{{ __('portal_web.'.$label) }}</strong></a></li>
        @endforeach
        @if(config('deposits.enabled'))<li><a class="pw-item" href="{{ route('portal.deposits') }}"><strong>{{ __('deposits.portal.nav') }}</strong></a></li>@endif
        @if($portalCtx['practices'] > 1)<li><a class="pw-item" href="{{ route('portal.choose') }}"><strong>{{ __('portal_web.nav.switch_practice') }}</strong></a></li>@endif
    </ul>
    <h2>{{ __('portal_web.theme.title') }}</h2>
    <div class="pw-actions">
        <button type="button" class="mv-btn mv-btn-ghost mv-btn-sm" data-theme-choice="auto">{{ __('portal_web.theme.auto') }}</button>
        <button type="button" class="mv-btn mv-btn-ghost mv-btn-sm" data-theme-choice="light">{{ __('portal_web.theme.light') }}</button>
        <button type="button" class="mv-btn mv-btn-ghost mv-btn-sm" data-theme-choice="dark">{{ __('portal_web.theme.dark') }}</button>
    </div>
    @include('portal._install')
    <form method="post" action="{{ route('portal.logout') }}" data-logout class="pw-actions">@csrf<button class="mv-btn mv-btn-ghost" type="submit">{{ __('portal_web.logout') }}</button></form>
</x-portal.layout>
