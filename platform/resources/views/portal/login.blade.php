<x-portal.layout :title="__('portal_web.login.title')">
    <div class="pw-narrow">
        <h1>{{ __('portal_web.login.title') }}</h1>
        <p>{{ __('portal_web.login.intro') }}</p>
        <form method="post" action="{{ route('portal.login.send') }}" class="pw-card" novalidate>
            @csrf
            <div class="pw-field">
                <label for="phone">{{ __('portal_web.login.phone') }}</label>
                <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="+387 61 123 456" value="{{ old('phone') }}" required autofocus aria-describedby="phone-help">
                <p id="phone-help" class="pw-muted pw-small">{{ __('portal_web.login.phone_help') }}</p>
            </div>
            <button class="mv-btn mv-btn-primary" type="submit">{{ __('portal_web.login.send') }}</button>
        </form>
        <p class="pw-muted pw-small">{{ __('portal_web.login.privacy') }}</p>
        <p class="pw-muted pw-small">{{ __('messaging.login_hint') }}</p>
        @include('portal._install')
    </div>
</x-portal.layout>
