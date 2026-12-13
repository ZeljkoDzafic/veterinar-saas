<x-portal.layout :title="__('portal_web.login.title')">
    <div class="pw-narrow">
        <h1>{{ __('portal_web.login.title') }}</h1>
        <form method="post" action="{{ route('portal.password') }}" class="pw-card">
            @csrf
            <div class="pw-field">
                <label for="email">E-mail</label>
                <input id="email" type="email" name="email" autocomplete="username" required value="{{ old('email') }}">
            </div>
            <div class="pw-field">
                <label for="password">{{ __('portal_web.account.password') }}</label>
                <input id="password" type="password" name="password" autocomplete="current-password" required>
            </div>
            <button class="mv-btn mv-btn-primary">{{ __('portal_web.login.title') }}</button>
        </form>
        <details class="pw-card" @if($errors->has('email')) open @endif>
            <summary>{{ __('portal_web.account.register') }}</summary>
            <form method="post" action="{{ route('portal.register.start') }}">
                @csrf
                <div class="pw-field">
                    <label for="registration-email">{{ __('portal_web.account.email') }}</label>
                    <input id="registration-email" type="email" name="email" autocomplete="email" required>
                </div>
                <button class="mv-btn mv-btn-primary">{{ __('portal_web.login.send') }}</button>
            </form>
        </details>
        <h2>{{ __('portal_web.login.phone') }}</h2>
        <p>{{ __('portal_web.login.intro') }}</p>
        <form method="post" action="{{ route('portal.login.send') }}" class="pw-card" novalidate>
            @csrf
            <div class="pw-field">
                <label for="phone">{{ __('portal_web.login.phone') }}</label>
                <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="+387 61 123 456" value="{{ old('phone') }}" required aria-describedby="phone-help">
                <p id="phone-help" class="pw-muted pw-small">{{ __('portal_web.login.phone_help') }}</p>
            </div>
            <button class="mv-btn mv-btn-primary" type="submit">{{ __('portal_web.login.send') }}</button>
        </form>
        <p class="pw-muted pw-small">{{ __('portal_web.login.privacy') }}</p>
        @include('portal._install')
    </div>
</x-portal.layout>
