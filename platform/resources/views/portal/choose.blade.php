<x-portal.layout :title="__('portal_web.choose.title')">
    <div class="pw-narrow">
        <h1>{{ __('portal_web.choose.title') }}</h1>
        <p>{{ __('portal_web.choose.intro') }}</p>
        <ul class="pw-list">
            @foreach($choices as $c)
                <li>
                    <form method="post" action="{{ route('portal.choose.select') }}" class="pw-item">
                        @csrf
                        <input type="hidden" name="owner" value="{{ $c['id'] }}">
                        <strong>{{ $c['practice'] }}</strong>
                        <span class="pw-muted">
                            @if($c['pets'] > 0){{ trans_choice('portal_web.choose.pets', $c['pets'], ['count' => $c['pets']]) }}@endif
                            @if($c['pets'] > 0 && $c['farms'] > 0) · @endif
                            @if($c['farms'] > 0){{ trans_choice('portal_web.choose.farms', $c['farms'], ['count' => $c['farms']]) }}@endif
                        </span>
                        <button class="mv-btn mv-btn-primary mv-btn-sm" type="submit">{{ $current === $c['id'] ? __('portal_web.choose.current') : __('portal_web.choose.open') }}</button>
                    </form>
                </li>
            @endforeach
        </ul>
        <form method="post" action="{{ route('portal.logout') }}" data-logout>@csrf<button class="pw-linkbtn" type="submit">{{ __('portal_web.logout') }}</button></form>
    </div>
</x-portal.layout>
