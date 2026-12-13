<x-portal.layout :title="__('portal_web.account.register')" active="more">
    <div class="pw-narrow">
        <h1>{{ __('portal_web.account.register') }}</h1>
        @if($verified)
            <form method="post" action="{{ route('portal.register.save') }}" class="pw-card">
                @csrf
                <div class="pw-field">
                    <label for="email">{{ __('portal_web.account.email') }}</label>
                    <input id="email" type="email" name="email" autocomplete="username" required value="{{ old('email', $portalOwner->email) }}">
                </div>
                @foreach(['password', 'password_confirmation'] as $field)
                    <div class="pw-field">
                        <label for="{{ $field }}">{{ __('portal_web.account.'.$field) }}</label>
                        <input id="{{ $field }}" type="password" name="{{ $field }}" autocomplete="new-password" minlength="12" maxlength="128" required>
                    </div>
                @endforeach
                <button class="mv-btn mv-btn-primary">{{ __('portal_web.account.save') }}</button>
            </form>
        @else
            <p>{{ __('portal_web.account.again') }}</p>
            <form method="post" action="{{ route('portal.logout') }}" data-logout>
                @csrf
                <button class="mv-btn mv-btn-primary">{{ __('portal_web.logout') }}</button>
            </form>
        @endif
    </div>
</x-portal.layout>
