<x-portal.layout :title="__('portal_web.nav.data')" active="more">
    <h1>{{ __('portal_web.nav.data') }}</h1>
    <div class="pw-card"><h3>{{ __('portal_web.data.export_title') }}</h3><p class="pw-muted">{{ __('portal_web.data.export_text') }}</p>
        <a class="mv-btn mv-btn-primary" href="{{ route('portal.data.export') }}">{{ __('portal_web.data.export_button') }}</a></div>
    <div class="pw-card"><h3>{{ __('portal_web.data.delete_title') }}</h3><p class="pw-muted">{{ __('portal_web.data.delete_text') }}</p>
        <a class="mv-btn mv-btn-danger" href="{{ route('owner-request.form') }}">{{ __('portal_web.data.delete_button') }}</a></div>
    <div class="pw-card"><h3>{{ __('portal_web.data.sessions_title') }}</h3><p class="pw-muted">{{ __('portal_web.data.sessions_text') }}</p>
        <form method="post" action="{{ route('portal.logout') }}" data-logout>@csrf<button class="mv-btn mv-btn-ghost" type="submit">{{ __('portal_web.logout') }}</button></form></div>
</x-portal.layout>
