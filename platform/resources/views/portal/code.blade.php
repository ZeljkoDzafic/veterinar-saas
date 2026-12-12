<x-portal.layout :title="__('portal_web.code.title')">
    <div class="pw-narrow">
        <h1>{{ __('portal_web.code.title') }}</h1>
        <p>{{ __('portal_web.code.intro') }}</p>
        <form method="post" action="{{ route('portal.login.verify') }}" class="pw-card" novalidate>
            @csrf
            <div class="pw-field">
                <label for="code">{{ __('portal_web.code.label') }}</label>
                <input id="code" class="pw-code" name="code" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code" required autofocus>
            </div>
            <button class="mv-btn mv-btn-primary" type="submit">{{ __('portal_web.code.submit') }}</button>
        </form>
        <p><a href="{{ route('portal.login') }}">{{ __('portal_web.code.other_phone') }}</a></p>
    </div>
</x-portal.layout>
