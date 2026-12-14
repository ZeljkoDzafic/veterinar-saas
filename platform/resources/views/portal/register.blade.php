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
                @php
                    $acceptText = str_replace(
                        [':terms', ':privacy'],
                        ['<a href="'.e(route('legal.terms')).'" target="_blank" rel="noopener">'.e(__('legal.register_accept_terms')).'</a>', '<a href="'.e(route('legal.privacy')).'" target="_blank" rel="noopener">'.e(__('legal.register_accept_privacy')).'</a>'],
                        e(__('legal.register_accept')),
                    );
                @endphp
                <div class="pw-field">
                    <label class="pw-check" for="accept_legal"><input id="accept_legal" type="checkbox" name="accept_legal" value="1" required @checked(old('accept_legal'))><span>{!! $acceptText !!}</span></label>
                    <small>{{ __('legal.register_version', ['version' => config('legal.version')]) }}</small>
                    @error('accept_legal')<p class="pw-error">{{ $message }}</p>@enderror
                </div>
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
