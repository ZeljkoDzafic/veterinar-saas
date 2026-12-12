<x-portal.layout :title="__('portal_web.nav.favorites')" active="more">
    <h1>{{ __('portal_web.nav.favorites') }}</h1>
    @if(count($favorites) === 0)
        <p class="pw-muted">{{ __('portal_web.favorites.none') }}</p>
    @else
        <ul class="pw-list">
            @foreach($favorites as $f)
                <li class="pw-item">
                    <div class="pw-item-head"><strong>{{ $f['practice']['name'] ?? '' }}@if($f['practitioner']) · {{ $f['practitioner']['name'] }}@endif</strong><span class="pw-muted">{{ $f['practice']['city'] ?? '' }}</span></div>
                    @if(! empty($f['practice']['phone']))<a href="tel:{{ $f['practice']['phone'] }}">{{ $f['practice']['phone'] }}</a>@endif
                    <form method="post" action="{{ route('portal.favorites.remove', $f['id']) }}">@csrf @method('DELETE')<button class="mv-btn mv-btn-danger mv-btn-sm" type="submit">{{ __('portal_web.favorites.remove') }}</button></form>
                </li>
            @endforeach
        </ul>
    @endif
    <form method="post" action="{{ route('portal.favorites.add') }}" class="pw-card">
        @csrf
        <div class="pw-field"><label for="practice">{{ __('portal_web.favorites.slug') }}</label><input id="practice" name="practice" type="text" maxlength="120" required><p class="pw-muted pw-small">{{ __('portal_web.favorites.slug_help') }} <a href="{{ route('directory.index') }}">{{ __('portal_web.favorites.directory') }}</a></p></div>
        <button class="mv-btn mv-btn-primary mv-btn-sm" type="submit">{{ __('portal_web.favorites.add') }}</button>
    </form>
</x-portal.layout>
